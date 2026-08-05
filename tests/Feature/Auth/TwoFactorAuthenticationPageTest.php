<?php

use App\Filament\Admin\Pages\TwoFactorAuthentication;
use App\Models\User;
use Livewire\Livewire;

it('mounts the 2FA setup page and generates a QR code', function () {
    $user = User::factory()->create([
        'google2fa_enabled' => false,
        'google2fa_secret' => null,
    ]);

    $this->actingAs($user);

    $component = Livewire::test(TwoFactorAuthentication::class);

    $component->assertOk();

    expect($user->fresh()->google2fa_secret)->not->toBeNull();
    expect($component->get('qrCodeSvg'))->toContain('<svg');
});

it('enables 2FA with a valid code', function () {
    $user = User::factory()->create([
        'google2fa_enabled' => false,
        'google2fa_secret' => null,
    ]);

    $this->actingAs($user);

    $component = Livewire::test(TwoFactorAuthentication::class);

    $secret = $user->fresh()->google2fa_secret;
    $code = (new \PragmaRX\Google2FA\Google2FA)->getCurrentOtp($secret);

    $component->set('data.verification_code', $code)
        ->call('enable');

    expect($user->fresh()->google2fa_enabled)->toBeTrue();
});

it('rejects an invalid verification code', function () {
    $user = User::factory()->create([
        'google2fa_enabled' => false,
        'google2fa_secret' => null,
    ]);

    $this->actingAs($user);

    Livewire::test(TwoFactorAuthentication::class)
        ->set('data.verification_code', '000000')
        ->call('enable');

    expect($user->fresh()->google2fa_enabled)->toBeFalse();
});

it('disables 2FA with the correct password', function () {
    $user = User::factory()->create([
        'password' => bcrypt('correct-password'),
        'google2fa_enabled' => true,
        'google2fa_secret' => (new \PragmaRX\Google2FA\Google2FA)->generateSecretKey(),
    ]);

    $this->actingAs($user);

    Livewire::test(TwoFactorAuthentication::class)
        ->set('disableData.password', 'correct-password')
        ->call('disable');

    $user->refresh();
    expect($user->google2fa_enabled)->toBeFalse();
    expect($user->google2fa_secret)->not->toBeNull(); // a fresh secret is generated for next setup
});

it('refuses to disable 2FA with the wrong password', function () {
    $secret = (new \PragmaRX\Google2FA\Google2FA)->generateSecretKey();
    $user = User::factory()->create([
        'password' => bcrypt('correct-password'),
        'google2fa_enabled' => true,
        'google2fa_secret' => $secret,
    ]);

    $this->actingAs($user);

    Livewire::test(TwoFactorAuthentication::class)
        ->set('disableData.password', 'wrong-password')
        ->call('disable');

    $user->refresh();
    expect($user->google2fa_enabled)->toBeTrue();
    expect($user->google2fa_secret)->toBe($secret);
});
