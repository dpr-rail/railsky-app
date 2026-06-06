<?php

namespace App\Filament\Admin\Resources\InfLevelCrossingResource\Pages;

use App\Filament\Admin\Resources\InfLevelCrossingResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfLevelCrossing extends EditRecord
{
    protected static string $resource = InfLevelCrossingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('open_wizard')
                ->label(__('railsky.infrastructure.level_crossing.actions.open_wizard'))
                ->icon('heroicon-o-calculator')
                ->color('warning')
                ->url(fn ($record) => route('filament.admin.pages.buvne-wizard', ['bu' => $record->id])),

            Actions\Action::make('export_ermittlungsblatt')
                ->label(__('railsky.infrastructure.level_crossing.actions.export_ermittlungsblatt'))
                ->icon('heroicon-o-calculator')
                ->color('success')
                ->visible(fn ($record) => $record && in_array($record->technical_security, [
                    \App\Models\InfLevelCrossing::SECURITY_NTG,
                    \App\Models\InfLevelCrossing::SECURITY_SONSTIGE,
                ]))
                ->url(fn ($record) => route('buvne.ermittlungsblatt.pdf', $record))
                ->openUrlInNewTab(),

            Actions\Action::make('export_pass')
                ->label(__('railsky.infrastructure.level_crossing.actions.export_pass'))
                ->icon('heroicon-o-document-text')
                ->color('info')
                ->url(fn ($record) => route('buvne.pass.pdf', $record))
                ->openUrlInNewTab(),

            Actions\DeleteAction::make(),
        ];
    }
}
