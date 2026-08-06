<?php

namespace App\Filament\Admin\Resources\AuditLogResource\Pages;

use App\Filament\Admin\Resources\AuditLogResource;
use Filament\Forms\Components\Placeholder;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ViewAuditLog extends ViewRecord
{
    protected static string $resource = AuditLogResource::class;

    public function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Ereignis')
                ->schema([
                    Placeholder::make('event')
                        ->label('Ereignis')
                        ->content(fn ($record) => $record->event),
                    Placeholder::make('created_at')
                        ->label('Zeitpunkt')
                        ->content(fn ($record) => $record->created_at->format('d.m.Y H:i:s')),
                    Placeholder::make('auditable_type')
                        ->label('Modell')
                        ->content(fn ($record) => class_basename($record->auditable_type)." (ID: {$record->auditable_id})"),
                    Placeholder::make('auditable_label')
                        ->label('Datensatz')
                        ->content(fn ($record) => $record->auditable_label ?? '-'),
                ])->columns(2),

            Section::make('Benutzer & Kontext')
                ->schema([
                    Placeholder::make('user_name')
                        ->label('Benutzer')
                        ->content(fn ($record) => $record->user_name ?? 'System'),
                    Placeholder::make('user_email')
                        ->label('E-Mail')
                        ->content(fn ($record) => $record->user_email ?? '-'),
                    Placeholder::make('ip_address')
                        ->label('IP-Adresse')
                        ->content(fn ($record) => $record->ip_address ?? '-'),
                    Placeholder::make('url')
                        ->label('URL')
                        ->content(fn ($record) => $record->url ?? '-'),
                ])->columns(2),

            Section::make('Alte Werte')
                ->schema([
                    Placeholder::make('old_values')
                        ->hiddenLabel()
                        ->content(fn ($record) => $record->old_values
                            ? new HtmlString('<pre class="text-xs overflow-auto">'.json_encode($record->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).'</pre>')
                            : new HtmlString('<em>–</em>')),
                ])
                ->visible(fn ($record) => ! empty($record->old_values))
                ->collapsible(),

            Section::make('Neue Werte')
                ->schema([
                    Placeholder::make('new_values')
                        ->hiddenLabel()
                        ->content(fn ($record) => $record->new_values
                            ? new HtmlString('<pre class="text-xs overflow-auto">'.json_encode($record->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).'</pre>')
                            : new HtmlString('<em>–</em>')),
                ])
                ->visible(fn ($record) => ! empty($record->new_values))
                ->collapsible(),
        ]);
    }
}
