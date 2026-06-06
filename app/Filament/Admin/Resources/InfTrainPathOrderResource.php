<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTrainPathOrderResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfRailwayOperator;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOperatingDay;
use App\Models\InfTrainPathOrder;
use App\Services\InfBuchfahrplanPdfService;
use App\Services\InfLineAccessService;
use App\Services\TrassenFlixSyncService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class InfTrainPathOrderResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfTrainPathOrder::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 31;

    public static function getNavigationLabel(): string
    {
        return 'Bestellungen';
    }

    public static function getLabel(): string
    {
        return 'Bestellung';
    }

    public static function getPluralLabel(): string
    {
        return 'Bestellungen';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.group');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            // TrassenFlix import notice
            Forms\Components\Placeholder::make('trassenflix_notice')
                ->label('')
                ->content(fn ($record) => $record?->trassenflix_source
                    ? new HtmlString(
                        '<div class="rounded-lg border border-warning-300 bg-warning-50 p-4 text-sm text-warning-800">'
                        .'<strong>TrassenFlix-Bestellung #'.$record->trassenflix_order_id.'</strong> — '
                        .'Nur Abfahrts- und Ankunftshalt wurden importiert. '
                        .'Bitte Zwischenhalte und Abfahrtszeiten bei den Trassen ergänzen.'
                        .'</div>'
                    )
                    : ''
                )
                ->visible(fn ($record) => (bool) $record?->trassenflix_source)
                ->columnSpanFull(),

            Section::make('Bestellung')->schema([
                Forms\Components\Select::make('railway_operator_id')
                    ->label('EVU-Kunde')
                    ->options(InfRailwayOperator::active()->orderBy('name')->get()->pluck('display_name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\TextInput::make('order_number')
                    ->label('Bestellnummer')
                    ->disabled()
                    ->placeholder('Wird automatisch vergeben'),
                Forms\Components\TextInput::make('title')
                    ->label('Titel / Betreff')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('notes')
                    ->label('Notizen')
                    ->rows(3)
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where(
                'line_id', app(InfLineAccessService::class)->getActiveLine()?->id
            ))
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('Bestellnr.')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('railwayOperator.short_code')
                    ->label('EVU'),
                Tables\Columns\TextColumn::make('title')
                    ->label('Titel')
                    ->searchable()
                    ->limit(40),
                Tables\Columns\TextColumn::make('trainPaths_count')
                    ->label('Trassen')
                    ->counts('trainPaths'),
                Tables\Columns\IconColumn::make('trassenflix_source')
                    ->label('TF')
                    ->boolean()
                    ->trueIcon('heroicon-o-arrows-right-left')
                    ->falseIcon('')
                    ->trueColor('warning')
                    ->tooltip('Bestellung aus TrassenFlix-Webshop'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'info' => 'open',
                        'warning' => 'offered',
                        'primary' => 'partially_confirmed',
                        'success' => 'confirmed',
                        'danger' => ['rejected', 'cancelled'],
                    ])
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'open' => 'In Bearbeitung',
                        'offered' => 'Angeboten',
                        'confirmed' => 'Bestätigt',
                        'partially_confirmed' => 'Teilbestätigt',
                        'rejected' => 'Abgelehnt',
                        'cancelled' => 'Storniert',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('processing_progress')
                    ->label('Bearb.')
                    ->getStateUsing(function (InfTrainPathOrder $record): string {
                        $total = $record->trainPaths()
                            ->whereNotIn('status', [InfTrainPath::STATUS_REJECTED, InfTrainPath::STATUS_CANCELLED])
                            ->count();
                        $processed = $record->trainPaths()
                            ->whereNotIn('status', [InfTrainPath::STATUS_REJECTED, InfTrainPath::STATUS_CANCELLED])
                            ->where('is_processed', true)
                            ->count();

                        return $total === 0 ? '—' : "{$processed}/{$total}";
                    })
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        $state === '—' => 'gray',
                        str_contains($state, '/') && explode('/', $state)[0] === explode('/', $state)[1] => 'success',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('requested_at')->label('Angefragt am')->dateTime()->toggleable(),
                Tables\Columns\TextColumn::make('confirmed_at')->label('Bestätigt am')->dateTime()->toggleable(),
            ])
            ->defaultSort('order_number', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'open' => 'In Bearbeitung',
                        'offered' => 'Angeboten',
                        'confirmed' => 'Bestätigt',
                        'partially_confirmed' => 'Teilbestätigt',
                        'rejected' => 'Abgelehnt',
                        'cancelled' => 'Storniert',
                    ]),
                Tables\Filters\TernaryFilter::make('trassenflix_source')
                    ->label('TrassenFlix-Bestellungen')
                    ->trueLabel('Nur TrassenFlix')
                    ->falseLabel('Nur intern'),
            ])
            ->actions([
                Actions\Action::make('push_buchfahrplan')
                    ->label(fn (InfTrainPathOrder $record) => $record->trassenflix_no_offer
                        ? 'Buchfahrplan senden (Auslieferung)'
                        : 'Buchfahrplan senden (Angebot)')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('info')
                    ->visible(fn (InfTrainPathOrder $record) => $record->trassenflix_source
                        && $record->trassenflix_order_id
                        && in_array($record->status, [
                            InfTrainPathOrder::STATUS_OPEN,
                            InfTrainPathOrder::STATUS_OFFERED,
                            InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED,
                        ])
                        && static::allTrassenProcessed($record))
                    ->modalHeading('Buchfahrplan an TrassenFlix senden')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label('Kommentar für den Kunden (optional)')
                            ->rows(3)
                            ->maxLength(500),
                    ])
                    ->action(function (InfTrainPathOrder $record, array $data) {
                        if (! empty($data['comment'])) {
                            $record->update(['notes' => $data['comment']]);
                        }

                        $error = app(TrassenFlixSyncService::class)->pushBuchfahrplan($record);
                        if ($error) {
                            Notification::make()->danger()->title('Übertragung fehlgeschlagen')->body($error)->send();

                            return;
                        }

                        if ($record->trassenflix_no_offer) {
                            $record->update(['status' => InfTrainPathOrder::STATUS_CONFIRMED, 'confirmed_at' => now()]);
                            Notification::make()->success()->title('Buchfahrplan gesendet — Bestellung ausgeliefert')->send();
                        } else {
                            $record->update(['status' => InfTrainPathOrder::STATUS_OFFERED]);
                            Notification::make()->success()->title('Buchfahrplan gesendet — Angebot übermittelt')->send();
                        }
                    }),
                Actions\Action::make('confirm')
                    ->label('Bestätigen')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (InfTrainPathOrder $record) => $record->status === InfTrainPathOrder::STATUS_OPEN
                        && ! $record->trassenflix_source)
                    ->requiresConfirmation()
                    ->action(function (InfTrainPathOrder $record) {
                        $record->update(['status' => InfTrainPathOrder::STATUS_CONFIRMED, 'confirmed_at' => now()]);
                        Notification::make()->success()->title('Bestellung bestätigt')->send();
                    }),
                Actions\Action::make('reopen')
                    ->label('Wiedereröffnen')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (InfTrainPathOrder $record) => in_array($record->status, [
                        InfTrainPathOrder::STATUS_CANCELLED,
                        InfTrainPathOrder::STATUS_REJECTED,
                    ]))
                    ->requiresConfirmation()
                    ->modalHeading('Bestellung wiedereröffnen')
                    ->modalDescription('Die Bestellung wird auf "In Bearbeitung" zurückgesetzt.')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label('Kommentar (optional)')
                            ->rows(2)
                            ->maxLength(500),
                    ])
                    ->action(function (InfTrainPathOrder $record, array $data) {
                        if (! empty($data['comment'])) {
                            $record->update(['notes' => $data['comment']]);
                        }
                        $record->update(['status' => InfTrainPathOrder::STATUS_OPEN]);
                        if ($record->trassenflix_source && $record->trassenflix_order_id) {
                            app(TrassenFlixSyncService::class)->reopenInTrassenFlix($record);
                        }
                        Notification::make()->success()->title('Bestellung wiedereröffnet')->send();
                    }),
                Actions\Action::make('reject_order')
                    ->label('Ablehnen')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label('Ablehnungsgrund')
                            ->required()
                            ->rows(3)
                            ->maxLength(500),
                    ])
                    ->visible(fn (InfTrainPathOrder $record) => $record->status === InfTrainPathOrder::STATUS_OPEN)
                    ->action(function (InfTrainPathOrder $record, array $data) {
                        $record->update(['notes' => $data['comment']]);
                        $record->trainPaths()->update(['status' => InfTrainPath::STATUS_REJECTED]);
                        $record->update(['status' => InfTrainPathOrder::STATUS_REJECTED]);
                        Notification::make()->success()->title('Bestellung abgelehnt')->send();
                    }),
                Actions\Action::make('cancel_order')
                    ->label('Stornieren')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->modalHeading('Bestellung stornieren')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label('Stornierungsgrund (optional)')
                            ->rows(3)
                            ->maxLength(500),
                    ])
                    ->visible(fn (InfTrainPathOrder $record) => in_array($record->status, [
                        InfTrainPathOrder::STATUS_CONFIRMED,
                        InfTrainPathOrder::STATUS_OFFERED,
                        InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED,
                    ]))
                    ->action(function (InfTrainPathOrder $record, array $data) {
                        if (! empty($data['comment'])) {
                            $record->update(['notes' => $data['comment']]);
                        }
                        $record->update(['status' => InfTrainPathOrder::STATUS_CANCELLED]);
                        Notification::make()->success()->title('Bestellung storniert')->send();
                    }),
                Actions\Action::make('add_trasse')
                    ->label('Neue Trasse')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(fn (InfTrainPathOrder $record) => ! in_array($record->status, [
                        InfTrainPathOrder::STATUS_CONFIRMED,
                        InfTrainPathOrder::STATUS_REJECTED,
                        InfTrainPathOrder::STATUS_CANCELLED,
                    ]) && ($record->trainPaths()->doesntExist()
                        || $record->trainPaths()
                            ->whereHas('operatingDays', fn ($q) => $q->where('operating_date', '>=', today()))
                            ->exists()))
                    ->url(fn (InfTrainPathOrder $record) => InfTrainPathResource::getUrl('create', [
                        'order_id' => $record->id,
                        'railway_operator_id' => $record->railway_operator_id,
                    ])),
                Actions\Action::make('export')
                    ->label('Buchfahrplan exportieren')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->modalHeading('Buchfahrplan exportieren')
                    ->modalDescription('Alle Exporte erzeugen einen Buchfahrplan im VzG-Format.')
                    ->modalSubmitActionLabel('PDF erstellen')
                    ->modalWidth('lg')
                    ->form(function (InfTrainPathOrder $record): array {
                        // Train options for this order
                        $trainOptions = $record->trainPaths()
                            ->with('operatingDays')
                            ->orderBy('train_number')
                            ->get()
                            ->mapWithKeys(fn ($t) => [
                                $t->id => $t->train_number
                                    .($t->vehicle_type ? " – {$t->vehicle_type}" : '')
                                    .($t->operatingDays->count()
                                        ? ' ('.$t->operatingDays->count().' VT)'
                                        : ''),
                            ]);

                        // All operating dates within this order (unique, sorted)
                        $dateOptions = InfTrainPathOperatingDay::whereHas(
                            'trainPath',
                            fn ($q) => $q->where('order_id', $record->id)
                        )
                            ->pluck('operating_date')
                            ->map(fn ($d) => is_string($d) ? $d : $d->format('Y-m-d'))
                            ->unique()
                            ->sort()
                            ->mapWithKeys(fn ($d) => [
                                $d => Carbon::parse($d)->translatedFormat('D, d.m.Y'),
                            ])
                            ->toArray();

                        return [
                            Forms\Components\Radio::make('train_scope')
                                ->label('Trassen')
                                ->options([
                                    'all' => 'Alle Trassen dieser Bestellung',
                                    'one_train' => 'Eine bestimmte Trasse:',
                                ])
                                ->default('all')
                                ->live()
                                ->required(),

                            Forms\Components\Select::make('train_path_id')
                                ->label('Trasse auswählen')
                                ->options($trainOptions)
                                ->searchable()
                                ->visible(fn (Get $get) => $get('train_scope') === 'one_train')
                                ->required(fn (Get $get) => $get('train_scope') === 'one_train'),

                            Forms\Components\Radio::make('date_scope')
                                ->label('Verkehrstage')
                                ->options([
                                    'all' => 'Alle Verkehrstage',
                                    'one_day' => 'Ein bestimmter Verkehrstag:',
                                ])
                                ->default('all')
                                ->live()
                                ->required(),

                            Forms\Components\Select::make('operating_date')
                                ->label('Verkehrstag auswählen')
                                ->options($dateOptions)
                                ->searchable()
                                ->visible(fn (Get $get) => $get('date_scope') === 'one_day')
                                ->required(fn (Get $get) => $get('date_scope') === 'one_day'),

                            Forms\Components\Toggle::make('include_overview')
                                ->label('Übersichtsseite voranstellen (Verkehrstage mit Zugliste)')
                                ->default(true)
                                ->visible($record->trainPaths()->count() > 1),
                        ];
                    })
                    ->action(function (InfTrainPathOrder $record, array $data, \Livewire\Component $livewire) {
                        $trainScope = $data['train_scope'] ?? 'all';
                        $dateScope = $data['date_scope'] ?? 'all';
                        $date = ($dateScope === 'one_day') ? ($data['operating_date'] ?? null) : null;
                        $trainPathId = (int) ($data['train_path_id'] ?? 0);

                        // Determine which train path IDs to include
                        if ($trainScope === 'one_train' && $trainPathId) {
                            $trainPathIds = [$trainPathId];
                        } else {
                            $allIds = $record->trainPaths()->pluck('id');

                            if ($dateScope === 'one_day' && $date) {
                                $trainPathIds = InfTrainPathOperatingDay::whereIn('train_path_id', $allIds)
                                    ->where('operating_date', $date)
                                    ->pluck('train_path_id')
                                    ->unique()
                                    ->toArray();
                            } else {
                                $trainPathIds = $allIds->toArray();
                            }
                        }

                        $urlParams = array_filter([
                            'trains' => implode(',', array_filter($trainPathIds)),
                            'date' => $date,
                            'overview' => ($data['include_overview'] ?? false) ? '1' : null,
                        ]);

                        // Conflict check — warn if trains cross on single-track sections
                        $service = app(InfBuchfahrplanPdfService::class);
                        $conflicts = $service->detectExportConflicts($trainPathIds, $date);

                        if (! empty($conflicts)) {
                            $rows = [];
                            foreach ($conflicts as $c) {
                                $dateStr = collect($c['dates'])
                                    ->map(fn ($d) => Carbon::parse($d)->translatedFormat('D d.m.'))
                                    ->implode(', ');
                                $linkA = route('filament.admin.resources.inf-train-paths.edit', $c['train_a_id']);
                                $linkB = route('filament.admin.resources.inf-train-paths.edit', $c['train_b_id']);
                                $rows[] = '<li>'
                                    .'<a href="'.$linkA.'" style="font-weight:bold;">Zug '.e($c['train_a_number']).'</a>'
                                    .' ↔ '
                                    .'<a href="'.$linkB.'" style="font-weight:bold;">Zug '.e($c['train_b_number']).'</a>'
                                    .' &nbsp;|&nbsp; '.e($dateStr)
                                    .' &nbsp;|&nbsp; km '.e($c['km_from']).'–'.e($c['km_to'])
                                    .' ('.e($c['location']).')'
                                    .'</li>';
                            }
                            $body = new HtmlString(
                                'Folgende Trassen überschneiden sich auf eingleisigen Abschnitten:<br>'
                                .'<ul style="margin:4px 0 0 14px;padding:0;">'.implode('', $rows).'</ul>'
                            );

                            Notification::make()
                                ->danger()
                                ->title('⚠ Kreuzungskonflikte festgestellt')
                                ->body($body)
                                ->actions([
                                    Actions\Action::make('export_anyway')
                                        ->label('Trotzdem exportieren')
                                        ->color('danger')
                                        ->url(route('timetable.buchfahrplan.trains.pdf', $urlParams)),
                                ])
                                ->persistent()
                                ->send();

                            return; // modal closes; user decides via notification button
                        }

                        $livewire->redirect(
                            route('timetable.buchfahrplan.trains.pdf', $urlParams),
                            navigate: false
                        );
                    }),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfTrainPathOrders::route('/'),
            'create' => Pages\CreateInfTrainPathOrder::route('/create'),
            'edit' => Pages\EditInfTrainPathOrder::route('/{record}/edit'),
        ];
    }

    public static function allTrassenProcessed(InfTrainPathOrder $record): bool
    {
        $active = $record->trainPaths()
            ->whereNotIn('status', [InfTrainPath::STATUS_REJECTED, InfTrainPath::STATUS_CANCELLED]);

        return $active->exists() && $active->where('is_processed', false)->doesntExist();
    }
}
