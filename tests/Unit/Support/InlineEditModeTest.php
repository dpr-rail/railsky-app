<?php

use App\Models\User;
use App\Support\InlineEditMode;
use Illuminate\Support\HtmlString;

beforeEach(function () {
    InlineEditMode::flush();
});

it('behaves identically to __() when inline edit mode is off', function () {
    expect(t('railsky.common.cancel'))->toBe(__('railsky.common.cancel'));
});

it('passes replacements through when off', function () {
    expect(t('railsky.impersonation.banner', ['name' => 'Max']))
        ->toBe(__('railsky.impersonation.banner', ['name' => 'Max']));
});

it('respects an explicit locale when off', function () {
    expect(t('railsky.common.cancel', [], 'en'))
        ->toBe(__('railsky.common.cancel', [], 'en'));
});

it('never throws when there is no authenticated user or session state', function () {
    expect(fn () => InlineEditMode::isActive())->not->toThrow(Throwable::class);
    expect(InlineEditMode::isActive())->toBeFalse();
});

it('always passes non-railsky keys straight through to __(), even in active mode', function () {
    $admin = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    test()->actingAs($admin);
    session(['inline_translate_mode' => true]);
    InlineEditMode::flush();

    expect(t('validation.required'))->toBe(__('validation.required'));
});

it('wraps railsky.* labels in a clickable HtmlString span when mode is active for a tenant admin', function () {
    $admin = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    test()->actingAs($admin);
    session(['inline_translate_mode' => true]);
    InlineEditMode::flush();

    $result = t('railsky.common.cancel');

    expect($result)->toBeInstanceOf(HtmlString::class);
    expect((string) $result)
        ->toContain('data-i18n-key="railsky.common.cancel"')
        ->toContain('class="railsky-i18n-editable"');
});

it('does not activate for a non-admin user even with the session flag set', function () {
    $user = User::factory()->create(['user_type' => 'user', 'is_active' => true]);
    test()->actingAs($user);
    session(['inline_translate_mode' => true]);
    InlineEditMode::flush();

    expect(t('railsky.common.cancel'))->toBe(__('railsky.common.cancel'));
});

it('resolves the de/en pair for a key via the database translation loader', function () {
    [$de, $en] = InlineEditMode::resolvePair('railsky.common.cancel');

    expect($de)->toBe(__('railsky.common.cancel', [], 'de'));
    expect($en)->toBe(__('railsky.common.cancel', [], 'en'));
});
