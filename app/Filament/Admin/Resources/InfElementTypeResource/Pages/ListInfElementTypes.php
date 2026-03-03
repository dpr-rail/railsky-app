<?php

namespace App\Filament\Admin\Resources\InfElementTypeResource\Pages;

use App\Filament\Admin\Resources\InfElementTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfElementTypes extends ListRecords
{
    protected static string $resource = InfElementTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('viewTree')
                ->label(__('railsky.infrastructure.element_types.view_tree'))
                ->icon('heroicon-o-rectangle-group')
                ->url(fn () => route('filament.admin.pages.element-type-tree')),
            Actions\CreateAction::make(),
        ];
    }
}
