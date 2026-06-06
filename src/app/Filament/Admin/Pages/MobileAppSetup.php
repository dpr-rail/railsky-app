<?php

namespace App\Filament\Admin\Pages;

use App\Helpers\QrEncryption;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MobileAppSetup extends Page
{
    protected string $view = 'filament.admin.pages.mobile-app-setup';

    protected static ?int $navigationSort = 100;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-device-phone-mobile';
    }

    public static function getNavigationLabel(): string
    {
        return 'Mobile App Setup';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Administration';
    }

    public ?string $qrCodeSvg = null;

    public ?string $expiresAt = null;

    public ?string $oneTimeToken = null;

    /**
     * Generate QR-Code for mobile app onboarding
     */
    public function generateQrCode(): void
    {
        $user = auth()->user();
        $tenant = tenant();

        if (! $user || ! $tenant) {
            $this->notify('danger', 'User or tenant not found');

            return;
        }

        // 1. Generate One-Time-Token
        $this->oneTimeToken = Str::random(64);
        $expiresAt = now()->addMinutes(5);
        $this->expiresAt = $expiresAt->toIso8601String();

        // 2. Store in zentrale DB
        try {
            DB::connection('central')->table('onboarding_tokens')->insert([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'token' => hash('sha256', $this->oneTimeToken),
                'expires_at' => $expiresAt,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Table might not exist yet → show friendly error
            \Log::error('Failed to create onboarding token', [
                'error' => $e->getMessage(),
                'hint' => 'Run migration: create_onboarding_tokens_table.php',
            ]);

            $this->notify('danger', 'QR-Code generation failed. Database table missing. Check logs.');

            return;
        }

        // 3. Create QR Payload
        $payload = [
            'tenant_subdomain' => (string) $tenant->id, // Convert to string for Flutter compatibility
            'one_time_token' => $this->oneTimeToken,
            'user_id' => $user->id,
            'expires_at' => $this->expiresAt,
            'api_version' => 'v1',
        ];

        // 4. Encrypt Payload (AES-256) - Flutter-compatible format
        try {
            $encryptedPayload = QrEncryption::encrypt($payload);
        } catch (\Exception $e) {
            \Log::error('QR encryption failed', [
                'error' => $e->getMessage(),
                'hint' => 'Check QR_ENCRYPTION_KEY in .env (must be 32 characters)',
            ]);

            $this->notify('danger', 'Encryption failed: '.$e->getMessage());

            return;
        }

        // 5. Generate QR-Code (SVG format)
        $this->qrCodeSvg = QrCode::size(300)
            ->margin(2)
            ->errorCorrection('M')
            ->format('svg')
            ->generate($encryptedPayload);

        // Log QR generation for audit
        \Log::info('QR-Code generated for mobile app onboarding', [
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'expires_at' => $expiresAt->toIso8601String(),
        ]);

        $this->notify('success', 'QR-Code generated! Scan within 5 minutes.');
    }

    /**
     * Clear QR-Code (after expiry or manual clear)
     */
    public function clearQrCode(): void
    {
        $this->qrCodeSvg = null;
        $this->expiresAt = null;
        $this->oneTimeToken = null;

        $this->notify('info', 'QR-Code cleared.');
    }

    /**
     * Send notification to user
     */
    protected function notify(string $type, string $message): void
    {
        match ($type) {
            'success' => \Filament\Notifications\Notification::make()
                ->success()
                ->title($message)
                ->send(),
            'danger' => \Filament\Notifications\Notification::make()
                ->danger()
                ->title($message)
                ->send(),
            'info' => \Filament\Notifications\Notification::make()
                ->info()
                ->title($message)
                ->send(),
            default => \Filament\Notifications\Notification::make()
                ->title($message)
                ->send(),
        };
    }

    /**
     * Check if user can access this page
     */
    public static function canAccess(array $parameters = []): bool
    {
        // Allow all authenticated tenant users
        // (No subscription requirement for mobile app setup)
        return auth()->check() && tenant();
    }
}
