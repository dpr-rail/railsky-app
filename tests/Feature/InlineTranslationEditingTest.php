<?php

use App\Models\Settings;
use App\Models\Translation;
use App\Models\User;

function actingAsInlineTranslateAdmin(): User
{
    $admin = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    test()->actingAs($admin);

    return $admin;
}

it('rejects guests from saving an inline translation', function () {
    $response = $this->postJson(route('admin.inline-translations.update'), [
        'key' => 'railsky.common.cancel',
        'de' => 'Abbrechen',
        'en' => 'Cancel',
    ]);

    $response->assertUnauthorized();
});

it('rejects non-admin users from saving an inline translation', function () {
    $user = User::factory()->create(['user_type' => 'user', 'is_active' => true]);
    $this->actingAs($user);

    $response = $this->postJson(route('admin.inline-translations.update'), [
        'key' => 'railsky.common.cancel',
        'de' => 'Abbrechen',
        'en' => 'Cancel',
    ]);

    $response->assertForbidden();
});

it('lets a tenant admin save a translation and clears the cache so it is immediately visible', function () {
    actingAsInlineTranslateAdmin();

    $response = $this->postJson(route('admin.inline-translations.update'), [
        'key' => 'railsky.common.cancel',
        'de' => 'Neuer Text DE',
        'en' => 'New text EN',
    ]);

    $response->assertOk()->assertJson(['success' => true]);

    expect(__('railsky.common.cancel', [], 'de'))->toBe('Neuer Text DE');
    expect(__('railsky.common.cancel', [], 'en'))->toBe('New text EN');
});

it('rejects keys outside the railsky namespace', function () {
    actingAsInlineTranslateAdmin();

    $response = $this->postJson(route('admin.inline-translations.update'), [
        'key' => 'validation.required',
        'de' => 'Pflichtfeld',
        'en' => 'Required',
    ]);

    $response->assertStatus(422);
});

it('rejects edits to is_system protected translations', function () {
    actingAsInlineTranslateAdmin();

    Translation::create([
        'key' => 'railsky.protected.example',
        'locale' => 'de',
        'value' => 'Geschützt',
        'group' => 'railsky',
        'is_system' => true,
    ]);

    $response = $this->postJson(route('admin.inline-translations.update'), [
        'key' => 'railsky.protected.example',
        'de' => 'Versuch',
        'en' => 'Attempt',
    ]);

    $response->assertStatus(422)->assertJson(['success' => false]);
    expect(Translation::where('key', 'railsky.protected.example')->where('locale', 'de')->first()->value)
        ->toBe('Geschützt');
});

it('toggles inline translate mode only in the session, not on the Settings singleton', function () {
    actingAsInlineTranslateAdmin();

    expect(session('inline_translate_mode', false))->toBeFalse();

    $this->post(route('admin.toggle-inline-translate'));

    expect(session('inline_translate_mode'))->toBeTrue();
    expect(Settings::current()->refresh()->getAttributes())->not->toHaveKey('inline_translate_mode');
});

it('rejects non-admin users from toggling inline translate mode', function () {
    $user = User::factory()->create(['user_type' => 'user', 'is_active' => true]);
    $this->actingAs($user);

    $response = $this->post(route('admin.toggle-inline-translate'));

    $response->assertForbidden();
});

it('renders a Filament resource label as a clickable span once translate mode is on', function () {
    actingAsInlineTranslateAdmin();
    Settings::current()->update(['setup_completed' => true]);

    $response = $this->get(route('filament.admin.resources.roles.index'));

    $response->assertOk();
    $response->assertDontSee('data-i18n-key="railsky.labels.name"', false);

    $this->post(route('admin.toggle-inline-translate'));
    \App\Support\InlineEditMode::flush();

    $response = $this->get(route('filament.admin.resources.roles.index'));

    $response->assertOk();
    $response->assertSee('data-i18n-key="railsky.labels.name"', false);
});
