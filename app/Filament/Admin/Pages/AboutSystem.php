<?php

namespace App\Filament\Admin\Pages;

use App\Models\Settings;
use App\Services\UpdateCheckerService;
use Filament\Pages\Page;

/**
 * Version, license, third-party components, imprint and update status.
 * Not shown in the sidebar — reached via a card on the Settings page
 * (Administration → Einstellungen → General), same pattern as
 * TenantSettings/ModuleSettings.
 */
class AboutSystem extends Page
{
    protected static ?string $slug = 'about';

    protected string $view = 'filament.admin.pages.about-system';

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.about_system.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.pages.about_system.title');
    }

    public function getViewData(): array
    {
        return [
            'version' => config('railsky.version'),
            'github_repo' => config('railsky.github_repo'),
            'update' => app(UpdateCheckerService::class)->getCachedUpdate(),
            'imprint_text' => Settings::current()->imprint_text,
        ];
    }
}
