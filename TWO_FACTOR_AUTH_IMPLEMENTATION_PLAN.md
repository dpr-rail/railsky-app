# Two-Factor Authentication (2FA/MFA) System - Implementation Plan

**Version:** 1.0
**Created:** 2025-10-18
**Scope:** Multi-Factor Authentication for RailSky Application (MANDATORY FOR ALL USERS)

## Executive Summary

This plan outlines the implementation of a **mandatory** Two-Factor Authentication (2FA/MFA) system for RailSky. ALL users must enable 2FA - it is not optional.

**Key Architecture Decisions:**
- **Mandatory:** ALL users MUST enable 2FA, no exceptions
- **Primary Method:** TOTP via Authenticator Apps (Google Authenticator, Authy, etc.)
- **Fallback Method:** Email-based verification codes
- **Future Extension:** SSO (Single Sign-On) as billable feature
- **Grace Period:** 7 days after account creation to set up 2FA
- **Recovery Codes:** One-time backup codes for emergency access
- **Multi-Tenancy:** System-wide enforcement, not per-tenant

**Estimated Total Time:** 10-14 hours

---

## Phase 1: Database Schema & Migrations (2-3 hours)

### 1.1 Two-Factor Authentication Table

**Migration:** `add_two_factor_authentication_columns_to_users_table.php`

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // TOTP Secret (encrypted)
            $table->text('two_factor_secret')->nullable()->after('password');

            // Recovery Codes (encrypted JSON array)
            $table->text('two_factor_recovery_codes')->nullable();

            // Confirmed Timestamp
            $table->timestamp('two_factor_confirmed_at')->nullable();

            // Email Code (temporary, for email-based 2FA)
            $table->string('two_factor_email_code', 6)->nullable();
            $table->timestamp('two_factor_email_code_expires_at')->nullable();

            // Grace period end date (7 days after account creation)
            $table->timestamp('two_factor_grace_period_ends_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'two_factor_email_code',
                'two_factor_email_code_expires_at',
                'two_factor_grace_period_ends_at',
            ]);
        });
    }
};
```

### 1.2 System Settings for 2FA

**Migration:** `add_two_factor_settings_to_system_settings_table.php`

```php
Schema::table('system_settings', function (Blueprint $table) {
    // Email code validity (minutes)
    $table->integer('two_factor_email_code_validity_minutes')->default(10);

    // Number of recovery codes to generate
    $table->integer('two_factor_recovery_codes_count')->default(8);

    // Grace period days (not configurable per tenant)
    $table->integer('two_factor_grace_period_days')->default(7);
});
```

### 1.3 User Observer for Grace Period

**File:** `app/Observers/UserObserver.php`

```php
<?php

namespace App\Observers;

use App\Models\User;

class UserObserver
{
    public function created(User $user): void
    {
        // Set grace period end date (7 days from now)
        $gracePeriodDays = \App\Models\SystemSetting::first()->two_factor_grace_period_days ?? 7;

        $user->two_factor_grace_period_ends_at = now()->addDays($gracePeriodDays);
        $user->save();
    }
}
```

**Register in `AppServiceProvider::boot()`:**

```php
User::observe(UserObserver::class);
```

---

## Phase 2: Core 2FA Service (3-4 hours)

### 2.1 Two-Factor Authentication Service

**File:** `app/Services/TwoFactorAuthenticationService.php`

```php
<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthenticationService
{
    protected Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    /**
     * Enable 2FA for user (TOTP method)
     */
    public function enable(User $user): array
    {
        // Generate secret
        $secret = $this->google2fa->generateSecretKey();

        // Store encrypted secret (not confirmed yet)
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_confirmed_at' => null,
        ])->save();

        return [
            'secret' => $secret,
            'qr_code_svg' => $this->generateQrCodeSvg($user, $secret),
            'qr_code_url' => $this->getQrCodeUrl($user, $secret),
        ];
    }

    /**
     * Confirm 2FA setup with verification code
     */
    public function confirm(User $user, string $code): bool
    {
        if (!$user->two_factor_secret) {
            return false;
        }

        $secret = Crypt::decryptString($user->two_factor_secret);

        if (!$this->verify($user, $code)) {
            return false;
        }

        // Generate recovery codes
        $recoveryCodes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes)),
        ])->save();

        return true;
    }

    /**
     * Verify TOTP code
     */
    public function verify(User $user, string $code): bool
    {
        if (!$user->two_factor_secret) {
            return false;
        }

        $secret = Crypt::decryptString($user->two_factor_secret);

        return $this->google2fa->verifyKey($secret, $code);
    }

    /**
     * Verify recovery code
     */
    public function verifyRecoveryCode(User $user, string $code): bool
    {
        if (!$user->two_factor_recovery_codes) {
            return false;
        }

        $recoveryCodes = json_decode(
            Crypt::decryptString($user->two_factor_recovery_codes),
            true
        );

        // Check if code exists
        $index = array_search($code, $recoveryCodes);

        if ($index === false) {
            return false;
        }

        // Remove used recovery code
        unset($recoveryCodes[$index]);

        // Save remaining codes
        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_values($recoveryCodes))),
        ])->save();

        return true;
    }

    /**
     * Regenerate recovery codes
     */
    public function regenerateRecoveryCodes(User $user): Collection
    {
        $recoveryCodes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes)),
        ])->save();

        return collect($recoveryCodes);
    }

    /**
     * Get recovery codes for display
     */
    public function getRecoveryCodes(User $user): ?Collection
    {
        if (!$user->two_factor_recovery_codes) {
            return null;
        }

        $recoveryCodes = json_decode(
            Crypt::decryptString($user->two_factor_recovery_codes),
            true
        );

        return collect($recoveryCodes);
    }

    /**
     * Generate QR code SVG
     */
    protected function generateQrCodeSvg(User $user, string $secret): string
    {
        $qrCodeUrl = $this->getQrCodeUrl($user, $secret);

        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);

        return $writer->writeString($qrCodeUrl);
    }

    /**
     * Get QR code URL for authenticator apps
     */
    protected function getQrCodeUrl(User $user, string $secret): string
    {
        $appName = config('app.name');
        $email = $user->email;

        return $this->google2fa->getQRCodeUrl(
            $appName,
            $email,
            $secret
        );
    }

    /**
     * Generate recovery codes
     */
    protected function generateRecoveryCodes(): array
    {
        $count = \App\Models\SystemSetting::first()->two_factor_recovery_codes_count ?? 8;

        return Collection::times($count, function () {
            return Str::random(10) . '-' . Str::random(10);
        })->all();
    }

    /**
     * Send email verification code
     */
    public function sendEmailCode(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(
            \App\Models\SystemSetting::first()->two_factor_email_code_validity_minutes ?? 10
        );

        $user->forceFill([
            'two_factor_email_code' => $code,
            'two_factor_email_code_expires_at' => $expiresAt,
        ])->save();

        // Send email
        $user->notify(new \App\Notifications\TwoFactorCodeNotification($code, $expiresAt));
    }

    /**
     * Verify email code
     */
    public function verifyEmailCode(User $user, string $code): bool
    {
        if (!$user->two_factor_email_code || !$user->two_factor_email_code_expires_at) {
            return false;
        }

        if ($user->two_factor_email_code_expires_at->isPast()) {
            return false;
        }

        if ($user->two_factor_email_code !== $code) {
            return false;
        }

        // Clear email code after successful verification
        $user->forceFill([
            'two_factor_email_code' => null,
            'two_factor_email_code_expires_at' => null,
        ])->save();

        return true;
    }
}
```

---

## Phase 3: Mandatory 2FA Middleware (3-4 hours)

### 3.1 Require Two-Factor Authentication Middleware

**File:** `app/Http/Middleware/RequireTwoFactorAuthentication.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;

class RequireTwoFactorAuthentication
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if (!$user) {
            return $next($request);
        }

        // Skip 2FA check for these routes
        $exemptRoutes = [
            'filament.admin.two-factor.setup',
            'filament.admin.two-factor.challenge',
            'filament.admin.auth.logout',
        ];

        if ($request->routeIs($exemptRoutes)) {
            return $next($request);
        }

        // Check if user has 2FA enabled
        if (!$user->two_factor_confirmed_at) {
            // Check if grace period has expired
            if ($user->two_factor_grace_period_ends_at && now()->greaterThan($user->two_factor_grace_period_ends_at)) {
                // Grace period expired - FORCE setup
                Notification::make()
                    ->warning()
                    ->title('Two-Factor Authentication Required')
                    ->body('You must enable two-factor authentication to continue using the system.')
                    ->persistent()
                    ->send();

                return redirect()->route('filament.admin.two-factor.setup');
            } else {
                // Within grace period - show reminder
                $daysLeft = now()->diffInDays($user->two_factor_grace_period_ends_at);

                Notification::make()
                    ->warning()
                    ->title('Enable Two-Factor Authentication')
                    ->body("You have {$daysLeft} days left to enable 2FA. Click here to set it up now.")
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('setup')
                            ->label('Set Up Now')
                            ->url(route('filament.admin.two-factor.setup')),
                    ])
                    ->persistent()
                    ->send();
            }
        }

        // Check if 2FA challenge is needed (for already enabled users)
        if ($user->two_factor_confirmed_at && !$request->session()->get('two_factor_verified')) {
            return redirect()->route('filament.admin.two-factor.challenge');
        }

        return $next($request);
    }
}
```

**Register Middleware in `bootstrap/app.php`:**

```php
$middleware->web(append: [
    \App\Http\Middleware\RequireTwoFactorAuthentication::class,
]);
```

### 3.2 Login Flow Modification

**File:** `app/Http/Controllers/Auth/AuthenticatedSessionController.php` (or Filament Login)

```php
public function store(Request $request)
{
    $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (!Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
        throw ValidationException::withMessages([
            'email' => __('auth.failed'),
        ]);
    }

    $user = Auth::user();

    // Check if 2FA is enabled for this user
    if ($user->two_factor_confirmed_at) {
        // Logout and store user ID for 2FA challenge
        Auth::logout();
        $request->session()->put('two_factor_user_id', $user->id);

        return redirect()->route('filament.admin.two-factor.challenge');
    }

    // If 2FA not enabled, check grace period
    if ($user->two_factor_grace_period_ends_at && now()->greaterThan($user->two_factor_grace_period_ends_at)) {
        // Grace period expired - force setup
        Auth::logout();
        return redirect()->route('filament.admin.auth.login')
            ->with('error', 'You must enable two-factor authentication before logging in.');
    }

    $request->session()->regenerate();

    return redirect()->intended(route('filament.admin.pages.dashboard'));
}
```

---

## Phase 4: Filament Pages & UI (3-4 hours)

### 4.1 Two-Factor Setup Page (Simplified - No Disable Option)

**File:** `app/Filament/Admin/Pages/TwoFactorSetup.php`

```php
<?php

namespace App\Filament\Admin\Pages;

use App\Services\TwoFactorAuthenticationService;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class TwoFactorSetup extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $view = 'filament.admin.pages.two-factor-setup';
    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static ?string $navigationLabel = 'Two-Factor Authentication';
    protected static ?string $navigationGroup = 'Security';
    protected static bool $shouldRegisterNavigation = false; // Hide from menu

    public ?array $data = [];
    public ?string $qrCodeSvg = null;
    public ?string $secret = null;
    public bool $setupComplete = false;
    public ?int $daysLeft = null;

    public function mount(): void
    {
        $user = Auth::user();

        if ($user->two_factor_confirmed_at) {
            $this->setupComplete = true;
        } else {
            // Calculate days left
            if ($user->two_factor_grace_period_ends_at) {
                $this->daysLeft = max(0, now()->diffInDays($user->two_factor_grace_period_ends_at, false));
            }

            // Generate QR code if not exists
            $twoFactorService = app(TwoFactorAuthenticationService::class);
            $result = $twoFactorService->enable($user);

            $this->qrCodeSvg = $result['qr_code_svg'];
            $this->secret = $result['secret'];
        }

        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('code')
                    ->label('Verification Code')
                    ->required()
                    ->maxLength(6)
                    ->helperText('Enter the 6-digit code from your authenticator app'),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        if ($this->setupComplete) {
            return [
                Actions\Action::make('regenerate_codes')
                    ->label('Regenerate Recovery Codes')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('This will invalidate your existing recovery codes. Make sure to save the new ones.')
                    ->action(function () {
                        $twoFactorService = app(TwoFactorAuthenticationService::class);
                        $codes = $twoFactorService->regenerateRecoveryCodes(Auth::user());

                        Notification::make()
                            ->success()
                            ->title('Recovery Codes Regenerated')
                            ->body('Please save your new recovery codes.')
                            ->persistent()
                            ->send();

                        $this->dispatch('show-recovery-codes', codes: $codes->toArray());
                    }),
            ];
        }

        return [
            Actions\Action::make('verify')
                ->label('Verify & Enable')
                ->action(function () {
                    $this->verifyAndEnable();
                }),
        ];
    }

    public function verifyAndEnable(): void
    {
        $data = $this->form->getState();

        $twoFactorService = app(TwoFactorAuthenticationService::class);
        $success = $twoFactorService->confirm(Auth::user(), $data['code']);

        if (!$success) {
            Notification::make()
                ->danger()
                ->title('Invalid Code')
                ->body('The verification code you entered is incorrect.')
                ->send();

            return;
        }

        // Get recovery codes
        $recoveryCodes = $twoFactorService->getRecoveryCodes(Auth::user());

        Notification::make()
            ->success()
            ->title('Two-Factor Authentication Enabled')
            ->body('Please save your recovery codes in a safe place.')
            ->persistent()
            ->send();

        // Show recovery codes
        $this->dispatch('show-recovery-codes', codes: $recoveryCodes->toArray());

        // Mark 2FA as verified for this session
        session()->put('two_factor_verified', true);

        $this->setupComplete = true;
    }
}
```

**View:** `resources/views/filament/admin/pages/two-factor-setup.blade.php`

```blade
<x-filament-panels::page>
    @if($setupComplete)
        <div class="space-y-6">
            <x-filament::section>
                <x-slot name="heading">
                    Two-Factor Authentication Enabled
                </x-slot>

                <x-slot name="description">
                    Your account is protected with two-factor authentication.
                </x-slot>

                <div class="text-center py-8">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-success-100 rounded-full mb-4">
                        <x-heroicon-o-shield-check class="w-8 h-8 text-success-600" />
                    </div>
                    <p class="text-lg font-medium">Two-Factor Authentication is Active</p>
                    <p class="text-sm text-gray-600 mt-2">Your account is secured</p>
                </div>
            </x-filament::section>

            <div class="flex justify-end gap-3">
                @foreach ($this->getFormActions() as $action)
                    {{ $action }}
                @endforeach
            </div>
        </div>
    @else
        <div class="space-y-6">
            @if($daysLeft !== null && $daysLeft > 0)
                <x-filament::section>
                    <div class="bg-warning-50 border border-warning-200 rounded-lg p-4">
                        <div class="flex items-start gap-3">
                            <x-heroicon-o-exclamation-triangle class="w-6 h-6 text-warning-600 flex-shrink-0 mt-0.5" />
                            <div>
                                <h3 class="font-semibold text-warning-900">Action Required</h3>
                                <p class="text-sm text-warning-700 mt-1">
                                    You have <strong>{{ $daysLeft }} day{{ $daysLeft > 1 ? 's' : '' }}</strong> left to enable two-factor authentication.
                                    After this grace period, you will not be able to log in without 2FA enabled.
                                </p>
                            </div>
                        </div>
                    </div>
                </x-filament::section>
            @elseif($daysLeft === 0)
                <x-filament::section>
                    <div class="bg-danger-50 border border-danger-200 rounded-lg p-4">
                        <div class="flex items-start gap-3">
                            <x-heroicon-o-shield-exclamation class="w-6 h-6 text-danger-600 flex-shrink-0 mt-0.5" />
                            <div>
                                <h3 class="font-semibold text-danger-900">Grace Period Expired</h3>
                                <p class="text-sm text-danger-700 mt-1">
                                    You must enable two-factor authentication NOW to continue using the system.
                                </p>
                            </div>
                        </div>
                    </div>
                </x-filament::section>
            @endif

            <x-filament::section>
                <x-slot name="heading">
                    Setup Two-Factor Authentication
                </x-slot>

                <x-slot name="description">
                    Scan the QR code with your authenticator app (Google Authenticator, Authy, Microsoft Authenticator, etc.)
                </x-slot>

                <div class="space-y-6">
                    <!-- QR Code -->
                    <div class="flex justify-center">
                        <div class="p-4 bg-white rounded-lg border">
                            {!! $qrCodeSvg !!}
                        </div>
                    </div>

                    <!-- Manual Entry -->
                    <div class="text-center">
                        <p class="text-sm text-gray-600 mb-2">Or enter this code manually:</p>
                        <code class="px-3 py-2 bg-gray-100 rounded text-sm font-mono">{{ $secret }}</code>
                    </div>

                    <!-- Verification Form -->
                    {{ $this->form }}
                </div>
            </x-filament::section>

            <div class="flex justify-end gap-3">
                @foreach ($this->getFormActions() as $action)
                    {{ $action }}
                @endforeach
            </div>
        </div>
    @endif

    <!-- Recovery Codes Modal -->
    <x-filament::modal id="recovery-codes-modal" width="lg">
        <x-slot name="heading">
            Save Your Recovery Codes
        </x-slot>

        <div class="space-y-4">
            <div class="bg-warning-50 border border-warning-200 rounded-lg p-4">
                <p class="text-sm text-warning-900 font-semibold">Important:</p>
                <ul class="text-sm text-warning-800 mt-2 space-y-1 list-disc list-inside">
                    <li>Store these codes in a safe place</li>
                    <li>Each code can only be used once</li>
                    <li>You'll need them if you lose access to your authenticator app</li>
                </ul>
            </div>

            <div id="recovery-codes-list" class="grid grid-cols-2 gap-2">
                <!-- Populated via Alpine.js -->
            </div>

            <x-filament::button
                color="gray"
                x-on:click="copyRecoveryCodes"
            >
                Copy All to Clipboard
            </x-filament::button>
        </div>
    </x-filament::modal>

    @script
    <script>
        $wire.on('show-recovery-codes', (event) => {
            const codes = event.codes;
            const list = document.getElementById('recovery-codes-list');

            list.innerHTML = codes.map(code =>
                `<code class="px-3 py-2 bg-gray-100 rounded text-sm font-mono break-all">${code}</code>`
            ).join('');

            Livewire.dispatch('open-modal', { id: 'recovery-codes-modal' });
        });

        function copyRecoveryCodes() {
            const codes = Array.from(document.querySelectorAll('#recovery-codes-list code'))
                .map(el => el.textContent)
                .join('\n');

            navigator.clipboard.writeText(codes);

            new FilamentNotification()
                .title('Copied to Clipboard')
                .success()
                .send();
        }
    </script>
    @endscript
</x-filament-panels::page>
```

### 4.2 Two-Factor Challenge Page

**File:** `app/Filament/Admin/Pages/TwoFactorChallenge.php`

```php
<?php

namespace App\Filament\Admin\Pages;

use App\Models\User;
use App\Services\TwoFactorAuthenticationService;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Illuminate\Support\Facades\Auth;

class TwoFactorChallenge extends SimplePage implements HasForms
{
    use InteractsWithForms;

    protected static string $view = 'filament.admin.pages.two-factor-challenge';

    public ?array $data = [];
    public bool $useRecoveryCode = false;
    public bool $useEmailCode = false;

    public function mount(): void
    {
        // Check if user ID is in session
        if (!session()->has('two_factor_user_id')) {
            return redirect()->route('filament.admin.auth.login');
        }

        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        $label = $this->useRecoveryCode ? 'Recovery Code' :
                 ($this->useEmailCode ? 'Email Code' : 'Authentication Code');

        $maxLength = $this->useRecoveryCode ? 21 : 6;

        $helperText = $this->useRecoveryCode
            ? 'Enter one of your recovery codes'
            : ($this->useEmailCode
                ? 'Enter the 6-digit code sent to your email'
                : 'Enter the 6-digit code from your authenticator app');

        return $form
            ->schema([
                Forms\Components\TextInput::make('code')
                    ->label($label)
                    ->required()
                    ->maxLength($maxLength)
                    ->helperText($helperText),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Actions\Action::make('verify')
                ->label('Verify')
                ->submit('verify'),

            Actions\Action::make('toggle_recovery')
                ->label($this->useRecoveryCode ? 'Use Authenticator Code' : 'Use Recovery Code')
                ->color('gray')
                ->action(function () {
                    $this->useRecoveryCode = !$this->useRecoveryCode;
                    $this->useEmailCode = false;
                    $this->form->fill();
                }),

            Actions\Action::make('use_email')
                ->label($this->useEmailCode ? 'Use Authenticator Code' : 'Send Code via Email')
                ->color('gray')
                ->action(function () {
                    if (!$this->useEmailCode) {
                        $this->sendEmailCode();
                    }
                    $this->useEmailCode = !$this->useEmailCode;
                    $this->useRecoveryCode = false;
                    $this->form->fill();
                }),
        ];
    }

    public function verify(): void
    {
        $data = $this->form->getState();
        $userId = session()->get('two_factor_user_id');
        $user = User::find($userId);

        if (!$user) {
            Notification::make()
                ->danger()
                ->title('Session Expired')
                ->send();

            return redirect()->route('filament.admin.auth.login');
        }

        $twoFactorService = app(TwoFactorAuthenticationService::class);

        if ($this->useRecoveryCode) {
            $verified = $twoFactorService->verifyRecoveryCode($user, $data['code']);
        } elseif ($this->useEmailCode) {
            $verified = $twoFactorService->verifyEmailCode($user, $data['code']);
        } else {
            $verified = $twoFactorService->verify($user, $data['code']);
        }

        if (!$verified) {
            Notification::make()
                ->danger()
                ->title('Invalid Code')
                ->body('The code you entered is incorrect.')
                ->send();

            return;
        }

        // Login user
        Auth::login($user);
        session()->forget('two_factor_user_id');
        session()->put('two_factor_verified', true);

        redirect()->intended(route('filament.admin.pages.dashboard'));
    }

    public function sendEmailCode(): void
    {
        $userId = session()->get('two_factor_user_id');
        $user = User::find($userId);

        if (!$user) {
            return;
        }

        $twoFactorService = app(TwoFactorAuthenticationService::class);
        $twoFactorService->sendEmailCode($user);

        Notification::make()
            ->success()
            ->title('Code Sent')
            ->body('A verification code has been sent to your email.')
            ->send();
    }
}
```

**View:** `resources/views/filament/admin/pages/two-factor-challenge.blade.php`

```blade
<div class="fi-simple-page">
    <section class="grid auto-cols-fr gap-y-6 py-12">
        <div class="fi-simple-main-ctn flex flex-col items-center">
            <div class="w-full max-w-md space-y-6">
                <div class="text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-primary-100 rounded-full mb-4">
                        <x-heroicon-o-shield-check class="w-8 h-8 text-primary-600" />
                    </div>
                    <h2 class="text-2xl font-bold">Two-Factor Authentication</h2>
                    <p class="text-sm text-gray-600 mt-2">
                        Enter your authentication code to continue
                    </p>
                </div>

                {{ $this->form }}

                <div class="flex justify-end gap-3">
                    @foreach ($this->getFormActions() as $action)
                        {{ $action }}
                    @endforeach
                </div>

                <div class="text-center">
                    <a href="{{ route('filament.admin.auth.login') }}" class="text-sm text-gray-600 hover:text-gray-900">
                        ← Back to login
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
```

---

## Phase 5: Notifications & Testing (2-3 hours)

### 5.1 Email Notification

**File:** `app/Notifications/TwoFactorCodeNotification.php`

```php
<?php

namespace App\Notifications;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TwoFactorCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $code,
        public Carbon $expiresAt
    ) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $minutes = $this->expiresAt->diffInMinutes();

        return (new MailMessage)
            ->subject('Your Two-Factor Authentication Code')
            ->greeting('Hello!')
            ->line('Your two-factor authentication code is:')
            ->line('**' . $this->code . '**')
            ->line("This code will expire in {$minutes} minutes.")
            ->line('If you did not request this code, please contact support immediately.');
    }
}
```

### 5.2 Pest Tests

**File:** `tests/Feature/TwoFactorAuthenticationTest.php`

```php
<?php

use App\Models\User;
use App\Services\TwoFactorAuthenticationService;

test('user has grace period set on creation', function () {
    $user = User::factory()->create();

    expect($user->two_factor_grace_period_ends_at)->not->toBeNull();
    expect($user->two_factor_grace_period_ends_at)->toBeGreaterThan(now());
});

test('user can enable two-factor authentication', function () {
    $user = User::factory()->create();
    $service = app(TwoFactorAuthenticationService::class);

    $result = $service->enable($user);

    expect($result)->toHaveKeys(['secret', 'qr_code_svg', 'qr_code_url']);
    expect($user->fresh()->two_factor_secret)->not->toBeNull();
    expect($user->fresh()->two_factor_confirmed_at)->toBeNull();
});

test('user can confirm two-factor authentication with valid code', function () {
    $user = User::factory()->create();
    $service = app(TwoFactorAuthenticationService::class);

    $result = $service->enable($user);
    $secret = $result['secret'];

    // Generate valid TOTP code
    $google2fa = new \PragmaRX\Google2FA\Google2FA();
    $validCode = $google2fa->getCurrentOtp($secret);

    $confirmed = $service->confirm($user, $validCode);

    expect($confirmed)->toBeTrue();
    expect($user->fresh()->two_factor_confirmed_at)->not->toBeNull();
    expect($user->fresh()->two_factor_recovery_codes)->not->toBeNull();
});

test('user cannot login after grace period without 2fa', function () {
    $user = User::factory()->create([
        'two_factor_grace_period_ends_at' => now()->subDay(),
    ]);

    $this->post(route('filament.admin.auth.login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('filament.admin.auth.login'));

    expect(Auth::check())->toBeFalse();
});

test('user with 2fa must complete challenge before accessing dashboard', function () {
    $user = User::factory()->create([
        'two_factor_confirmed_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('filament.admin.pages.dashboard'))
        ->assertRedirect(route('filament.admin.two-factor.challenge'));
});

test('user can verify with recovery code', function () {
    $user = User::factory()->create([
        'two_factor_confirmed_at' => now(),
    ]);

    $service = app(TwoFactorAuthenticationService::class);
    $codes = $service->regenerateRecoveryCodes($user);

    $verified = $service->verifyRecoveryCode($user, $codes->first());

    expect($verified)->toBeTrue();

    // Recovery code should be removed after use
    $remainingCodes = $service->getRecoveryCodes($user);
    expect($remainingCodes)->not->toContain($codes->first());
});
```

---

## Phase 6: Configuration & Deployment (1-2 hours)

### 6.1 Package Installation

```bash
composer require bacon/bacon-qr-code pragmarx/google2fa
```

### 6.2 Routes Registration

**File:** `routes/web.php`

```php
use App\Filament\Admin\Pages\TwoFactorSetup;
use App\Filament\Admin\Pages\TwoFactorChallenge;

Route::middleware(['web'])->group(function () {
    Route::get('/admin/two-factor/setup', TwoFactorSetup::class)
        ->name('filament.admin.two-factor.setup')
        ->middleware('auth');

    Route::get('/admin/two-factor/challenge', TwoFactorChallenge::class)
        ->name('filament.admin.two-factor.challenge');
});
```

### 6.3 Logout Handler Update

**Ensure session is cleared on logout:**

```php
public function destroy(Request $request)
{
    Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();
    $request->session()->forget('two_factor_verified');

    return redirect()->route('filament.admin.auth.login');
}
```

---

## Time Estimate Breakdown

| Phase | Task | Hours |
|-------|------|-------|
| 1 | Database Schema & Migrations | 2-3 |
| 2 | Core 2FA Service | 3-4 |
| 3 | Mandatory 2FA Middleware | 3-4 |
| 4 | Filament Pages & UI | 3-4 |
| 5 | Notifications & Testing | 2-3 |
| 6 | Configuration & Deployment | 1-2 |
| **TOTAL** | **10-14 hours** |

---

## Success Criteria

1. ✅ ALL users MUST enable 2FA (no exceptions)
2. ✅ 7-day grace period for new users
3. ✅ TOTP-based 2FA with authenticator apps
4. ✅ QR code generation works correctly
5. ✅ Recovery codes are generated and usable
6. ✅ Email-based verification codes work as fallback
7. ✅ Grace period enforcement works
8. ✅ Users cannot login after grace period without 2FA
9. ✅ Recovery code regeneration works
10. ✅ Session management is secure
11. ✅ All features are tested with Pest

---

## Key Differences from Optional 2FA

**Mandatory Enforcement:**
- No tenant-level toggle (system-wide enforcement)
- Grace period countdown shown prominently
- After grace period: Login blocked until 2FA enabled
- No "Disable 2FA" option (only regenerate recovery codes)
- Persistent warnings during grace period

**User Experience:**
- Clear messaging about requirement
- Visible countdown timer
- Helpful setup instructions
- Multiple authentication methods (TOTP, Email, Recovery Codes)

---

## Future Enhancements (Not in Scope)

- **SSO Integration** (as billable feature - separate implementation)
- **Hardware Security Keys** (FIDO2/WebAuthn)
- **SMS-based 2FA** (requires SMS provider integration)
- **Trusted Devices** (remember device for 30 days)
- **Activity log** for 2FA events

---

**Plan saved to:** `/home/daniel/railsky-app/TWO_FACTOR_AUTH_IMPLEMENTATION_PLAN.md`

**Ready for implementation:** ✅
**Estimated total time:** 10-14 hours
**Security Level:** High (Mandatory TOTP + Recovery Codes + Email Fallback)
**Enforcement:** System-wide (all users, no exceptions)
