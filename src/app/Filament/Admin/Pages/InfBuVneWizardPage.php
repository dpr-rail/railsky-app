<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfLevelCrossing;
use BackedEnum;
use Filament\Pages\Page;

class InfBuVneWizardPage extends Page
{
    use HasSubscriptionAccess;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_level_crossing';

    protected string $view = 'filament.admin.pages.inf-bu-vne-wizard-page';

    public function getMaxContentWidth(): \Filament\Support\Enums\Width|string|null
    {
        return \Filament\Support\Enums\Width::Full;
    }

    public int $buId = 0;

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return 'heroicon-o-calculator';
    }

    public function mount(): void
    {
        $bu = (int) request()->query('bu');

        abort_if($bu === 0, 404);
        abort_unless(InfLevelCrossing::where('id', $bu)->exists(), 404);

        $this->buId = $bu;
    }

    public static function getSlug(?\Filament\Panel $panel = null): string
    {
        return 'buvne-wizard';
    }

    public function getTitle(): string
    {
        $bu = InfLevelCrossing::find($this->buId);

        return 'Sicht-Wizard – '.($bu?->display_name ?? 'BÜ');
    }
}
