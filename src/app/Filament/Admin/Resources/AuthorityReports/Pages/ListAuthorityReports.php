<?php

namespace App\Filament\Admin\Resources\AuthorityReports\Pages;

use App\Filament\Admin\Resources\AuthorityReportResource;
use App\Models\AuthorityReport;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAuthorityReports extends ListRecords
{
    protected static string $resource = AuthorityReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Neue Meldung'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Alle Meldungen'),

            'drafts' => Tab::make('Entwürfe')
                ->modifyQueryUsing(fn (Builder $query) => $query->drafts())
                ->badge(fn () => AuthorityReport::where('tenant_id', auth()->user()->tenant_id)
                    ->drafts()
                    ->count()),

            'sent' => Tab::make('Versendet')
                ->modifyQueryUsing(fn (Builder $query) => $query->sent())
                ->badge(fn () => AuthorityReport::where('tenant_id', auth()->user()->tenant_id)
                    ->sent()
                    ->count()),

            'failed' => Tab::make('Fehlgeschlagen')
                ->modifyQueryUsing(fn (Builder $query) => $query->failed())
                ->badge(fn () => AuthorityReport::where('tenant_id', auth()->user()->tenant_id)
                    ->failed()
                    ->count())
                ->badgeColor('danger'),

            'formal' => Tab::make('Formale Meldungen')
                ->modifyQueryUsing(fn (Builder $query) => $query->formal()),

            'informal' => Tab::make('Korrespondenz')
                ->modifyQueryUsing(fn (Builder $query) => $query->informal()),
        ];
    }
}
