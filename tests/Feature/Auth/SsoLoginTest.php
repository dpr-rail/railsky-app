<?php

use App\Models\InstalledModule;
use App\Models\SocialAccount;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ModuleAccessService;
use App\Services\SsoService;
use App\Socialite\OidcProvider;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function () {
    $this->tenant = createTenant();
    InstalledModule::updateOrCreate(['code' => 'sso'], [
        'name' => 'SSO', 'item_type' => InstalledModule::TYPE_FEATURE, 'is_enabled' => true, 'sort_order' => 91,
    ]);
    app(ModuleAccessService::class)->clearCache();
    SystemSetting::set('sso.issuer', 'https://idp.example.com');
    SystemSetting::set('sso.client_id', 'cid');
    SystemSetting::set('sso.client_secret', 'secret', 'string', true);
});

function mockIdentity(string $email, string $sub = 'sub-1', array $raw = []): void
{
    $identity = (new SocialiteUser)->setRaw($raw)->map(['id' => $sub, 'email' => $email, 'name' => 'Test']);
    $driver = Mockery::mock(OidcProvider::class);
    $driver->shouldReceive('user')->andReturn($identity);
    $service = Mockery::mock(SsoService::class)->makePartial();
    $service->shouldReceive('driver')->andReturn($driver);
    app()->instance(SsoService::class, $service);
}

it('logs in an existing user and links the identity', function () {
    $user = User::factory()->create(['email' => 'a@example.com', 'is_active' => true]);
    mockIdentity('A@example.com');

    $this->get('/auth/sso/callback')->assertRedirect();

    $this->assertAuthenticatedAs($user);
    expect(SocialAccount::where('user_id', $user->id)->value('provider_user_id'))->toBe('sub-1');
});

it('rejects unknown e-mail addresses', function () {
    mockIdentity('nobody@example.com');

    $this->get('/auth/sso/callback')->assertRedirect(route('filament.admin.auth.login'));

    $this->assertGuest();
});

it('rejects inactive users', function () {
    User::factory()->create(['email' => 'b@example.com', 'is_active' => false]);
    mockIdentity('b@example.com');

    $this->get('/auth/sso/callback');

    $this->assertGuest();
});

it('rejects unverified e-mail addresses on first login', function () {
    User::factory()->create(['email' => 'c@example.com', 'is_active' => true]);
    mockIdentity('c@example.com', 'sub-9', ['email_verified' => false]);

    $this->get('/auth/sso/callback');

    $this->assertGuest();
});

it('returns 404 when the feature is disabled', function () {
    InstalledModule::where('code', 'sso')->update(['is_enabled' => false]);
    app(ModuleAccessService::class)->clearCache();

    $this->get('/auth/sso/redirect')->assertNotFound();
});

it('stores the client secret encrypted', function () {
    expect(SystemSetting::where('key', 'sso.client_secret')->value('value'))->not->toBe('secret')
        ->and(SystemSetting::get('sso.client_secret'))->toBe('secret');
});
