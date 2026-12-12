<?php

use App\Filament\Admin\Pages\Dashboard;
use Filament\Pages\BasePage;

it('has no translation keys referenced in code but missing from lang/de and lang/en', function () {
    $this->artisan('translations:check-missing')->assertExitCode(0);
});

it('keeps lang/de and lang/en in sync with no key drift', function () {
    $this->artisan('translations:check-drift')->assertExitCode(0);
});

it('has every custom Filament page define its own translated heading', function () {
    // Dashboard extends Filament's own Dashboard page, which already provides
    // a translated title via the filament-panels package language files.
    $excluded = [
        Dashboard::class,
    ];

    $offenders = [];

    foreach (glob(app_path('Filament/Admin/Pages/*.php')) as $file) {
        $class = 'App\\Filament\\Admin\\Pages\\'.basename($file, '.php');

        if (! class_exists($class) || in_array($class, $excluded, true)) {
            continue;
        }

        $reflection = new ReflectionClass($class);

        if ($reflection->isAbstract() || ! $reflection->isSubclassOf(BasePage::class)) {
            continue;
        }

        $overridesMethod = fn (string $method): bool => $reflection->hasMethod($method)
            && $reflection->getMethod($method)->getDeclaringClass()->getName() === $class;

        $hasOwnTitle = $overridesMethod('getTitle') || $overridesMethod('getHeading');

        $hasOwnProperty = false;
        foreach (['title', 'heading'] as $property) {
            if (! $reflection->hasProperty($property)) {
                continue;
            }

            $reflectionProperty = $reflection->getProperty($property);

            if ($reflectionProperty->getDeclaringClass()->getName() === $class
                && $reflectionProperty->getDefaultValue() !== null) {
                $hasOwnProperty = true;
            }
        }

        if (! $hasOwnTitle && ! $hasOwnProperty) {
            $offenders[] = $class;
        }
    }

    expect($offenders)->toBe([], 'These Filament pages have no translated getTitle()/getHeading() override and will '
        .'show a raw, English, auto-derived heading instead: '.implode(', ', $offenders));
});

it('has every Filament resource define its own translated singular and plural label', function () {
    $offenders = [];

    foreach (glob(app_path('Filament/Admin/Resources/*.php')) as $file) {
        $class = 'App\\Filament\\Admin\\Resources\\'.basename($file, '.php');

        if (! class_exists($class)) {
            continue;
        }

        $reflection = new ReflectionClass($class);

        if ($reflection->isAbstract() || ! $reflection->isSubclassOf(Filament\Resources\Resource::class)) {
            continue;
        }

        $overridesMethod = fn (string $method): bool => $reflection->hasMethod($method)
            && $reflection->getMethod($method)->getDeclaringClass()->getName() === $class;

        $hasSingular = $overridesMethod('getModelLabel') || $overridesMethod('getLabel');
        $hasPlural = $overridesMethod('getPluralModelLabel') || $overridesMethod('getPluralLabel');

        if (! $hasSingular || ! $hasPlural) {
            $offenders[] = $class;
        }
    }

    expect($offenders)->toBe([], 'These Filament resources are missing a translated getLabel()/getPluralLabel() '
        .'(or getModelLabel()/getPluralModelLabel()) override and will show raw English headings on their list/'
        .'create/edit/view pages: '.implode(', ', $offenders));
});
