<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\Settings;
use App\Services\ModuleAccessService;
use App\Services\SettingsCompletionService;
use App\Services\SettingsTabAccessService;
use Filament\Pages\Page;

class SettingsPage extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.admin.pages.settings-page';

    public string $activeTab = 'general';

    public array $activeSections = [
        'personnel' => 'grunddaten',
        'training' => 'inhalte',
        'infrastructure' => 'streckennetz',
        'exams' => 'pruefungstypen',
    ];

    public function setSection(string $tab, string $section): void
    {
        if ($tab === 'infrastructure' && $section === 'entgelte'
            && ! app(ModuleAccessService::class)->isFeatureEnabled('inf_timetable_management')) {
            return;
        }

        $this->activeSections = array_merge($this->activeSections, [$tab => $section]);
    }

    public function mount(): void
    {
        $user = auth()->user();
        $accessService = app(SettingsTabAccessService::class);

        if (! $accessService->canAccessSettings($user)) {
            $this->redirect(route('filament.admin.pages.dashboard'));

            return;
        }

        $tab = request()->query('tab', 'general');
        $visibleTabs = $accessService->getVisibleTabs($user);

        $this->activeTab = in_array($tab, $visibleTabs) ? $tab : ($visibleTabs[0] ?? 'general');
    }

    public function getTabStatuses(): array
    {
        $tenant = Settings::current();
        if (! $tenant) {
            return [];
        }

        return app(SettingsCompletionService::class)->getAllStatuses($tenant);
    }

    public function getVisibleTabs(): array
    {
        $user = auth()->user();

        return app(SettingsTabAccessService::class)->getVisibleTabs($user);
    }

    public function isReadOnly(): bool
    {
        return app(SettingsTabAccessService::class)->isTabReadOnly(auth()->user(), $this->activeTab);
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.settings.title');
    }

    public function getTitle(): string
    {
        return __('railsky.settings.title');
    }
}
