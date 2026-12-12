<?php

use App\Filament\Admin\Pages\TwoFactorAuthentication;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->tenant = createTenant();
});

it('renders the MFA management page', function () {
    $this->actingAs(User::factory()->create(['is_active' => true]));

    Livewire::test(TwoFactorAuthentication::class)->assertOk();
});

it('maps the existing google2fa columns onto the Filament MFA contract', function () {
    $secret = (new Google2FA)->generateSecretKey();
    $user = User::factory()->create(['google2fa_secret' => $secret, 'google2fa_enabled' => true]);

    expect($user->getAppAuthenticationSecret())->toBe($secret);

    $user->saveAppAuthenticationSecret(null);
    $user->refresh();
    expect($user->google2fa_enabled)->toBeFalse()->and($user->google2fa_secret)->toBeNull();
});

it('ignores legacy unconfirmed secrets', function () {
    $user = User::factory()->create(['google2fa_secret' => 'ABCDEFGHIJKLMNOP', 'google2fa_enabled' => false]);

    expect($user->getAppAuthenticationSecret())->toBeNull();
});

it('stores recovery codes encrypted', function () {
    $user = User::factory()->create();
    $user->saveAppAuthenticationRecoveryCodes(['code-1', 'code-2']);

    expect($user->fresh()->getAppAuthenticationRecoveryCodes())->toBe(['code-1', 'code-2'])
        ->and(DB::table('users')->where('id', $user->id)->value('google2fa_recovery_codes'))->not->toContain('code-1');
});

it('toggles e-mail authentication', function () {
    $user = User::factory()->create();
    $user->toggleEmailAuthentication(true);

    expect($user->fresh()->hasEmailAuthentication())->toBeTrue();
});

it('challenges a user with an authenticator app at login and does not log them in yet', function () {
    $user = User::factory()->create([
        'is_active' => true,
        'password' => 'secret-pass-123',
        'google2fa_secret' => (new Google2FA)->generateSecretKey(),
        'google2fa_enabled' => true,
    ]);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'secret-pass-123'])
        ->call('authenticate');

    $this->assertGuest();
});
