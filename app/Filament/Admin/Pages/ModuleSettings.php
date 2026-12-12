<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\LockedWhenRestricted;
use App\Models\InstalledModule;
use App\Models\Settings;
use App\Services\ModuleAccessService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Lets the admin turn modules/features on or off. Doubles as the mandatory
 * first-run setup wizard: EnsureSetupCompleted middleware forces every
 * authenticated user here until settings.setup_completed is true.
 *
 * Not shown in the sidebar — reached via a card on the main Settings page
 * (Administration → Einstellungen → General) or via the setup-wizard redirect.
 */
class ModuleSettings extends Page implements HasForms
{
    use InteractsWithForms;
    use LockedWhenRestricted;

    protected static ?string $slug = 'module-settings';

    protected string $view = 'filament.admin.pages.module-settings';

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return 'Module & Features';
    }

    public function getTitle(): string
    {
        return 'Module & Features';
    }

    public function isSetupPending(): bool
    {
        return ! Settings::current()->setup_completed;
    }

    public function mount(): void
    {
        $data = InstalledModule::query()->pluck('is_enabled', 'code')->all();

        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];

        foreach (InstalledModule::query()->modules()->orderBy('sort_order')->get() as $module) {
            $children = [
                Forms\Components\Toggle::make($module->code)
                    ->label($module->name)
                    ->helperText($module->description)
                    ->live(),
            ];

            foreach (InstalledModule::query()->features()->where('parent_module_code', $module->code)->orderBy('sort_order')->get() as $feature) {
                $children[] = Forms\Components\Toggle::make($feature->code)
                    ->label($feature->name)
                    ->helperText($feature->description)
                    ->inline(false)
                    ->disabled(fn (Get $get) => ! $get($module->code))
                    ->visible(fn (Get $get) => (bool) $get($module->code));
            }

            $sections[] = Section::make($module->name)->schema($children)->columns(1);
        }

        $globalFeatures = InstalledModule::query()->features()->whereNull('parent_module_code')->orderBy('sort_order')->get();

        if ($globalFeatures->isNotEmpty()) {
            $children = [];
            foreach ($globalFeatures as $feature) {
                $children[] = Forms\Components\Toggle::make($feature->code)
                    ->label($feature->name)
                    ->helperText($feature->description);
            }

            $sections[] = Section::make('Weitere Features')->schema($children)->columns(1);
        }

        return $schema->components($sections)->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $code => $enabled) {
            InstalledModule::query()->where('code', $code)->update(['is_enabled' => (bool) $enabled]);
        }

        app(ModuleAccessService::class)->clearCache();

        $settings = Settings::current();
        $wasPending = ! $settings->setup_completed;

        if ($wasPending) {
            $settings->update(['setup_completed' => true]);
        }

        Notification::make()
            ->title(__('railsky.admin.module_settings.settings_saved'))
            ->success()
            ->send();

        if ($wasPending) {
            $this->redirect(route('filament.admin.pages.dashboard'));
        }
    }
}
