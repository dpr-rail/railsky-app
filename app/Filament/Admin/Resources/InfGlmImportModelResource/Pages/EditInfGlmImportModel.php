<?php

namespace App\Filament\Admin\Resources\InfGlmImportModelResource\Pages;

use App\Filament\Admin\Resources\InfGlmImportModelResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditInfGlmImportModel extends EditRecord
{
    protected static string $resource = InfGlmImportModelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('preview')
                ->label(__('railsky.track_geometry.actions.preview_file'))
                ->icon('heroicon-o-beaker')
                ->color('info')
                ->url(fn (Model $record) => InfGlmImportModelResource::getUrl('preview', ['record' => $record])),

            Actions\DeleteAction::make(),
        ];
    }
}
