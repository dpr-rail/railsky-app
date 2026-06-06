<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmailLogResource\Pages;
use App\Models\EmailLog;
use BackedEnum;
use Filament\Actions;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class EmailLogResource extends Resource
{
    protected static ?string $model = EmailLog::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope-open';

    protected static ?int $navigationSort = 90;

    public static function getNavigationLabel(): string
    {
        return 'E-Mail-Protokoll';
    }

    public static function getLabel(): string
    {
        return 'E-Mail';
    }

    public static function getPluralLabel(): string
    {
        return 'E-Mail-Protokoll';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.group');
    }

    // Read-only resource — no create/edit
    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('E-Mail-Details')->schema([
                Grid::make(2)->schema([
                    TextEntry::make('subject')->label('Betreff'),
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->color(fn (string $state) => match ($state) {
                            'sent' => 'success',
                            'failed' => 'danger',
                            default => 'gray',
                        })
                        ->formatStateUsing(fn (string $state) => match ($state) {
                            'sent' => 'Gesendet',
                            'failed' => 'Fehlgeschlagen',
                            default => $state,
                        }),
                    TextEntry::make('recipient_email')->label('Empfänger'),
                    TextEntry::make('sent_at')->label('Gesendet am')->dateTime('d.m.Y H:i:s'),
                    TextEntry::make('sentBy.name')->label('Gesendet von')->placeholder('–'),
                    TextEntry::make('mailable_type')
                        ->label('E-Mail-Typ')
                        ->formatStateUsing(fn (?string $state) => $state ? class_basename($state) : '–'),
                ]),
                TextEntry::make('attachment_names')
                    ->label('Anhänge')
                    ->formatStateUsing(fn ($state) => is_array($state) ? implode(', ', $state) : '–')
                    ->placeholder('Keine Anhänge'),
                TextEntry::make('body_preview')
                    ->label('Vorschau')
                    ->placeholder('–')
                    ->columnSpanFull(),
                TextEntry::make('error_message')
                    ->label('Fehlermeldung')
                    ->placeholder('–')
                    ->color('danger')
                    ->columnSpanFull()
                    ->visible(fn (EmailLog $record) => $record->status === 'failed'),
            ]),

            Section::make('Verknüpftes Objekt')->schema([
                Grid::make(2)->schema([
                    TextEntry::make('related_type')
                        ->label('Typ')
                        ->formatStateUsing(fn (?string $state) => $state ? class_basename($state) : '–'),
                    TextEntry::make('related_id')->label('ID')->placeholder('–'),
                ]),
            ])->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sent_at')
                    ->label('Zeitpunkt')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('subject')
                    ->label('Betreff')
                    ->searchable()
                    ->limit(50),
                Tables\Columns\TextColumn::make('recipient_email')
                    ->label('Empfänger')
                    ->searchable(),
                Tables\Columns\TextColumn::make('mailable_type')
                    ->label('Typ')
                    ->formatStateUsing(fn (?string $state) => $state ? class_basename($state) : '–')
                    ->placeholder('–'),
                Tables\Columns\TextColumn::make('attachment_names')
                    ->label('Anhänge')
                    ->formatStateUsing(fn ($state) => is_array($state) ? count($state).' Datei(en)' : '–')
                    ->placeholder('–'),
                Tables\Columns\TextColumn::make('sentBy.name')
                    ->label('Gesendet von')
                    ->placeholder('–'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'sent',
                        'danger' => 'failed',
                    ])
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'sent' => 'Gesendet',
                        'failed' => 'Fehlgeschlagen',
                        default => $state,
                    }),
            ])
            ->defaultSort('sent_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'sent' => 'Gesendet',
                        'failed' => 'Fehlgeschlagen',
                    ]),
                Tables\Filters\Filter::make('sent_at')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from')->label('Von'),
                        \Filament\Forms\Components\DatePicker::make('until')->label('Bis'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn ($q, $v) => $q->whereDate('sent_at', '>=', $v))
                            ->when($data['until'], fn ($q, $v) => $q->whereDate('sent_at', '<=', $v));
                    }),
            ])
            ->actions([
                Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmailLogs::route('/'),
            'view' => Pages\ViewEmailLog::route('/{record}'),
        ];
    }
}
