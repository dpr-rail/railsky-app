<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmailLogResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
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
    use HasModuleAccess;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static ?string $model = EmailLog::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope-open';

    protected static ?int $navigationSort = 90;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.email_log.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.email_log.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.email_log.plural_label');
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
            Section::make(__('railsky.admin.email_log.sections.details'))->schema([
                Grid::make(2)->schema([
                    TextEntry::make('subject')->label(__('railsky.admin.email_log.fields.subject')),
                    TextEntry::make('status')
                        ->label(__('railsky.fields.status'))
                        ->badge()
                        ->color(fn (string $state) => match ($state) {
                            'sent' => 'success',
                            'failed' => 'danger',
                            default => 'gray',
                        })
                        ->formatStateUsing(fn (string $state) => match ($state) {
                            'sent' => __('railsky.admin.email_log.status.sent'),
                            'failed' => __('railsky.admin.email_log.status.failed'),
                            default => $state,
                        }),
                    TextEntry::make('recipient_email')->label(__('railsky.admin.email_log.fields.recipient')),
                    TextEntry::make('sent_at')->label(__('railsky.admin.email_log.fields.sent_at'))->dateTime('d.m.Y H:i:s'),
                    TextEntry::make('sentBy.name')->label(__('railsky.admin.email_log.fields.sent_by'))->placeholder('–'),
                    TextEntry::make('mailable_type')
                        ->label(__('railsky.admin.email_log.fields.email_type'))
                        ->formatStateUsing(fn (?string $state) => $state ? class_basename($state) : '–'),
                ]),
                TextEntry::make('attachment_names')
                    ->label(__('railsky.admin.email_log.fields.attachments'))
                    ->formatStateUsing(fn ($state) => is_array($state) ? implode(', ', $state) : '–')
                    ->placeholder(__('railsky.admin.email_log.fields.no_attachments')),
                TextEntry::make('body_preview')
                    ->label(__('railsky.admin.email_log.fields.preview'))
                    ->placeholder('–')
                    ->columnSpanFull(),
                TextEntry::make('error_message')
                    ->label(__('railsky.admin.email_log.fields.error_message'))
                    ->placeholder('–')
                    ->color('danger')
                    ->columnSpanFull()
                    ->visible(fn (EmailLog $record) => $record->status === 'failed'),
            ]),

            Section::make(__('railsky.admin.email_log.sections.linked_object'))->schema([
                Grid::make(2)->schema([
                    TextEntry::make('related_type')
                        ->label(__('railsky.labels.type'))
                        ->formatStateUsing(fn (?string $state) => $state ? class_basename($state) : '–'),
                    TextEntry::make('related_id')->label(__('railsky.labels.id'))->placeholder('–'),
                ]),
            ])->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sent_at')
                    ->label(__('railsky.admin.email_log.fields.sent_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('subject')
                    ->label(__('railsky.admin.email_log.fields.subject'))
                    ->searchable()
                    ->limit(50),
                Tables\Columns\TextColumn::make('recipient_email')
                    ->label(__('railsky.admin.email_log.fields.recipient'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('mailable_type')
                    ->label(__('railsky.labels.type'))
                    ->formatStateUsing(fn (?string $state) => $state ? class_basename($state) : '–')
                    ->placeholder('–'),
                Tables\Columns\TextColumn::make('attachment_names')
                    ->label(__('railsky.admin.email_log.fields.attachments'))
                    ->formatStateUsing(fn ($state) => is_array($state) ? __('railsky.admin.email_log.fields.file_count', ['count' => count($state)]) : '–')
                    ->placeholder('–'),
                Tables\Columns\TextColumn::make('sentBy.name')
                    ->label(__('railsky.admin.email_log.fields.sent_by'))
                    ->placeholder('–'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label(__('railsky.fields.status'))
                    ->colors([
                        'success' => 'sent',
                        'danger' => 'failed',
                    ])
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'sent' => __('railsky.admin.email_log.status.sent'),
                        'failed' => __('railsky.admin.email_log.status.failed'),
                        default => $state,
                    }),
            ])
            ->defaultSort('sent_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'sent' => __('railsky.admin.email_log.status.sent'),
                        'failed' => __('railsky.admin.email_log.status.failed'),
                    ]),
                Tables\Filters\Filter::make('sent_at')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from')->label(__('railsky.labels.date_from')),
                        \Filament\Forms\Components\DatePicker::make('until')->label(__('railsky.labels.date_until')),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn ($q, $v) => $q->whereDate('sent_at', '>=', $v))
                            ->when($data['until'], fn ($q, $v) => $q->whereDate('sent_at', '<=', $v));
                    }),
            ])
            ->recordActions([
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
