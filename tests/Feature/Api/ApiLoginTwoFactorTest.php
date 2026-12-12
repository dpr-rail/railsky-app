<?php

use App\Models\InstalledModule;
use App\Models\User;
use App\Services\ModuleAccessService;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

/*
 * The mobile login (AuthController::login) verifies TOTP codes itself via
 * pragmarx/google2fa. These tests use real codes so a major upgrade of the
 * 2FA libraries cannot silently break or bypass the second factor.
 */

beforeEach(function () {
    createTenant();

    InstalledModule::query()->updateOrInsert(
        ['code' => 'mobile_app_access'],
        ['name' => 'Mobile App-Zugriff', 'item_type' => 'feature', 'is_enabled' => true]
    );
    app(ModuleAccessService::class)->clearCache();

    $this->google2fa = new Google2FA;
    $this->secret = $this->google2fa->generateSecretKey();

    $this->user = User::factory()->create([
        'email' => 'mfa@example.com',
        'password' => Hash::make('password123'),
        'is_active' => true,
        'google2fa_secret' => $this->secret,
        'google2fa_enabled' => true,
    ]);

    $this->login = fn (array $extra = []) => $this->postJson('/api/v1/auth/login', [
        'email' => 'mfa@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ] + $extra);
});

it('asks for a two-factor code when 2FA is enabled and none is sent', function () {
    ($this->login)()
        ->assertStatus(401)
        ->assertJson(['requires_2fa' => true])
        ->assertJsonMissingPath('token');
});

it('rejects a wrong two-factor code', function () {
    $valid = $this->google2fa->getCurrentOtp($this->secret);
    $wrong = str_pad((string) (((int) $valid + 1) % 1000000), 6, '0', STR_PAD_LEFT);

    ($this->login)(['two_factor_code' => $wrong])
        ->assertStatus(401)
        ->assertJson(['requires_2fa' => true])
        ->assertJsonMissingPath('token');
});

it('logs in with a valid TOTP code and issues a token', function () {
    ($this->login)(['two_factor_code' => $this->google2fa->getCurrentOtp($this->secret)])
        ->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'email']]);
});

it('does not require a code when 2FA is not enabled', function () {
    $this->user->update(['google2fa_enabled' => false]);

    ($this->login)()
        ->assertOk()
        ->assertJsonStructure(['token']);
});

it('ignores a legacy unconfirmed secret (secret set, 2FA not enabled)', function () {
    $this->user->update(['google2fa_enabled' => false]);

    ($this->login)(['two_factor_code' => '000000'])
        ->assertOk();
});
