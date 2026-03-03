<?php

namespace App\Filament\Admin\Pages;

use App\Models\BillableItem;
use Filament\Actions\Action;
use Filament\Pages\Page;

class UpgradeRequired extends Page
{
    protected string $view = 'filament.admin.pages.upgrade-required';

    public ?string $type = null;

    public ?string $code = null;

    public ?BillableItem $item = null;

    public function mount(): void
    {
        $this->type = request()->query('type');
        $this->code = request()->query('code');

        if ($this->code) {
            $this->item = BillableItem::where('code', $this->code)->first();
        }
    }

    public static function getNavigationIcon(): ?string
    {
        return null;
    }

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return false;
    }

    public function getTitle(): string
    {
        return 'Upgrade Required';
    }

    public function getHeading(): string
    {
        return 'Upgrade Required';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('goToMarketplace')
                ->label('View Marketplace')
                ->icon('heroicon-o-shopping-cart')
                ->color('primary')
                ->url(route('filament.admin.pages.marketplace')),
        ];
    }
}
