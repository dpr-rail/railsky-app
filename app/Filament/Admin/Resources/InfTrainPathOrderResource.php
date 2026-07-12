<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTrainPathOrderResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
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
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfTrainPathOrder::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 31;

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.resources.train_path_order.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.resources.train_path_order.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.resources.train_path_order.plural_label');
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
                        .'<strong>'.__('railsky.infrastructure.train_path_order.labels.trassenflix_order_number', ['id' => $record->trassenflix_order_id]).'</strong> — '
                        .__('railsky.infrastructure.train_path_order.help.trassenflix_import_notice')
                        .'</div>'
                    )
                    : ''
                )
                ->visible(fn ($record) => (bool) $record?->trassenflix_source)
                ->columnSpanFull(),

            Section::make(__('railsky.infrastructure.train_path_order.sections.order'))->schema([
                Forms\Components\Select::make('railway_operator_id')
                    ->label(__('railsky.infrastructure.train_path.labels.railway_operator'))
                    ->options(InfRailwayOperator::active()->orderBy('name')->get()->pluck('display_name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\TextInput::make('order_number')
                    ->label(__('railsky.infrastructure.train_path_order.labels.order_number'))
                    ->disabled()
                    ->placeholder(__('railsky.infrastructure.train_path_order.labels.order_number_auto')),
                Forms\Components\TextInput::make('title')
                    ->label(__('railsky.infrastructure.train_path_order.labels.title_subject'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('notes')
                    ->label(__('railsky.labels.notes'))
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
                    ->label(__('railsky.infrastructure.train_path_order.labels.order_number_short'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('railwayOperator.short_code')
                    ->label(__('railsky.infrastructure.train_path.labels.railway_operator_short')),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('railsky.infrastructure.train_path_order.labels.title_short'))
                    ->searchable()
                    ->limit(40),
                Tables\Columns\TextColumn::make('trainPaths_count')
                    ->label(__('railsky.infrastructure.resources.train_path.plural_label'))
                    ->counts('trainPaths'),
                Tables\Columns\IconColumn::make('trassenflix_source')
                    ->label(__('railsky.infrastructure.train_path_order.labels.trassenflix_short'))
                    ->boolean()
                    ->trueIcon('heroicon-o-arrows-right-left')
                    ->falseIcon('')
                    ->trueColor('warning')
                    ->tooltip(__('railsky.infrastructure.train_path_order.help.trassenflix_tooltip')),
                Tables\Columns\BadgeColumn::make('status')
                    ->label(__('railsky.labels.status'))
                    ->colors([
                        'info' => 'open',
                        'warning' => 'offered',
                        'primary' => 'partially_confirmed',
                        'success' => 'confirmed',
                        'danger' => ['rejected', 'cancelled'],
                    ])
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'open' => __('railsky.timetable.path_order_status.open'),
                        'offered' => __('railsky.timetable.path_order_status.offered'),
                        'confirmed' => __('railsky.timetable.path_order_status.confirmed'),
                        'partially_confirmed' => __('railsky.timetable.path_order_status.partially_confirmed'),
                        'rejected' => __('railsky.timetable.path_order_status.rejected'),
                        'cancelled' => __('railsky.timetable.path_order_status.cancelled'),
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('processing_progress')
                    ->label(__('railsky.infrastructure.train_path_order.labels.processing_short'))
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
                Tables\Columns\TextColumn::make('requested_at')->label(__('railsky.infrastructure.train_path_order.labels.requested_at'))->dateTime()->toggleable(),
                Tables\Columns\TextColumn::make('confirmed_at')->label(__('railsky.infrastructure.train_path_order.labels.confirmed_at'))->dateTime()->toggleable(),
            ])
            ->defaultSort('order_number', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'open' => __('railsky.timetable.path_order_status.open'),
                        'offered' => __('railsky.timetable.path_order_status.offered'),
                        'confirmed' => __('railsky.timetable.path_order_status.confirmed'),
                        'partially_confirmed' => __('railsky.timetable.path_order_status.partially_confirmed'),
                        'rejected' => __('railsky.timetable.path_order_status.rejected'),
                        'cancelled' => __('railsky.timetable.path_order_status.cancelled'),
                    ]),
                Tables\Filters\TernaryFilter::make('trassenflix_source')
                    ->label(__('railsky.infrastructure.train_path_order.labels.trassenflix_orders'))
                    ->trueLabel(__('railsky.infrastructure.train_path_order.labels.trassenflix_only'))
                    ->falseLabel(__('railsky.infrastructure.train_path_order.labels.internal_only')),
            ])
            ->actions([
                Actions\Action::make('push_buchfahrplan')
                    ->label(fn (InfTrainPathOrder $record) => $record->trassenflix_no_offer
                        ? __('railsky.infrastructure.train_path_order.messages.action_label_delivery')
                        : __('railsky.infrastructure.train_path_order.messages.action_label_offer'))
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
                    ->modalHeading(__('railsky.infrastructure.train_path_order.modal.send_buchfahrplan_offer'))
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label(__('railsky.infrastructure.train_path_order.labels.comment_for_customer'))
                            ->rows(3)
                            ->maxLength(500),
                    ])
                    ->action(function (InfTrainPathOrder $record, array $data) {
                        if (! empty($data['comment'])) {
                            $record->update(['notes' => $data['comment']]);
                        }

                        $error = app(TrassenFlixSyncService::class)->pushBuchfahrplan($record);
                        if ($error) {
                            Notification::make()->danger()->title(__('railsky.infrastructure.train_path_order.messages.push_failed'))->body($error)->send();

                            return;
                        }

                        if ($record->trassenflix_no_offer) {
                            $record->update(['status' => InfTrainPathOrder::STATUS_CONFIRMED, 'confirmed_at' => now()]);
                            Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.buchfahrplan_delivered'))->send();
                        } else {
                            $record->update(['status' => InfTrainPathOrder::STATUS_OFFERED]);
                            Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.buchfahrplan_offered'))->send();
                        }
                    }),
                Actions\Action::make('confirm')
                    ->label(__('railsky.infrastructure.train_path.labels.confirm'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (InfTrainPathOrder $record) => $record->status === InfTrainPathOrder::STATUS_OPEN
                        && ! $record->trassenflix_source)
                    ->requiresConfirmation()
                    ->action(function (InfTrainPathOrder $record) {
                        $record->update(['status' => InfTrainPathOrder::STATUS_CONFIRMED, 'confirmed_at' => now()]);
                        Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.order_confirmed'))->send();
                    }),
                Actions\Action::make('reopen')
                    ->label(__('railsky.infrastructure.train_path_order.labels.reopen'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (InfTrainPathOrder $record) => in_array($record->status, [
                        InfTrainPathOrder::STATUS_CANCELLED,
                        InfTrainPathOrder::STATUS_REJECTED,
                    ]))
                    ->requiresConfirmation()
                    ->modalHeading(__('railsky.infrastructure.train_path_order.modal.reopen_order'))
                    ->modalDescription(__('railsky.infrastructure.train_path_order.help.reopen_confirm_description'))
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label(__('railsky.infrastructure.train_path_order.labels.comment_optional'))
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
                        Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.order_reopened'))->send();
                    }),
                Actions\Action::make('reject_order')
                    ->label(__('railsky.infrastructure.train_path.labels.reject'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label(__('railsky.infrastructure.train_path.labels.rejection_reason'))
                            ->required()
                            ->rows(3)
                            ->maxLength(500),
                    ])
                    ->visible(fn (InfTrainPathOrder $record) => $record->status === InfTrainPathOrder::STATUS_OPEN)
                    ->action(function (InfTrainPathOrder $record, array $data) {
                        $record->update(['notes' => $data['comment']]);
                        $record->trainPaths()->update(['status' => InfTrainPath::STATUS_REJECTED]);
                        $record->update(['status' => InfTrainPathOrder::STATUS_REJECTED]);
                        Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.order_rejected'))->send();
                    }),
                Actions\Action::make('cancel_order')
                    ->label(__('railsky.infrastructure.train_path_order.labels.cancel'))
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->modalHeading(__('railsky.infrastructure.train_path_order.modal.cancel_order'))
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label(__('railsky.infrastructure.train_path_order.labels.cancellation_reason_optional'))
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
                        Notification::make()->success()->title(__('railsky.infrastructure.train_path_order.messages.order_cancelled'))->send();
                    }),
                Actions\Action::make('add_trasse')
                    ->label(__('railsky.infrastructure.train_path_order.labels.new_train_path'))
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
                    ->label(__('railsky.infrastructure.train_path_order.labels.export_buchfahrplan'))
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->modalHeading(__('railsky.infrastructure.train_path_order.modal.export_buchfahrplan'))
                    ->modalDescription(__('railsky.infrastructure.train_path_order.help.export_description'))
                    ->modalSubmitActionLabel(__('railsky.infrastructure.train_path_order.modal.create_pdf'))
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
                                ->label(__('railsky.infrastructure.resources.train_path.plural_label'))
                                ->options([
                                    'all' => __('railsky.infrastructure.train_path_order.labels.all_train_paths_of_order'),
                                    'one_train' => __('railsky.infrastructure.train_path_order.labels.one_specific_train_path'),
                                ])
                                ->default('all')
                                ->live()
                                ->required(),

                            Forms\Components\Select::make('train_path_id')
                                ->label(__('railsky.infrastructure.train_path_order.labels.select_train_path'))
                                ->options($trainOptions)
                                ->searchable()
                                ->visible(fn (Get $get) => $get('train_scope') === 'one_train')
                                ->required(fn (Get $get) => $get('train_scope') === 'one_train'),

                            Forms\Components\Radio::make('date_scope')
                                ->label(__('railsky.infrastructure.train_path.labels.operating_days'))
                                ->options([
                                    'all' => __('railsky.infrastructure.train_path_order.labels.all_operating_days'),
                                    'one_day' => __('railsky.infrastructure.train_path_order.labels.one_specific_operating_day'),
                                ])
                                ->default('all')
                                ->live()
                                ->required(),

                            Forms\Components\Select::make('operating_date')
                                ->label(__('railsky.infrastructure.train_path_order.labels.select_operating_day'))
                                ->options($dateOptions)
                                ->searchable()
                                ->visible(fn (Get $get) => $get('date_scope') === 'one_day')
                                ->required(fn (Get $get) => $get('date_scope') === 'one_day'),

                            Forms\Components\Toggle::make('include_overview')
                                ->label(__('railsky.infrastructure.train_path_order.labels.include_overview_page'))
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
                                $trainPrefix = __('railsky.infrastructure.train_path_order.messages.train_prefix');
                                $rows[] = '<li>'
                                    .'<a href="'.$linkA.'" style="font-weight:bold;">'.$trainPrefix.' '.e($c['train_a_number']).'</a>'
                                    .' ↔ '
                                    .'<a href="'.$linkB.'" style="font-weight:bold;">'.$trainPrefix.' '.e($c['train_b_number']).'</a>'
                                    .' &nbsp;|&nbsp; '.e($dateStr)
                                    .' &nbsp;|&nbsp; km '.e($c['km_from']).'–'.e($c['km_to'])
                                    .' ('.e($c['location']).')'
                                    .'</li>';
                            }
                            $body = new HtmlString(
                                __('railsky.infrastructure.train_path_order.messages.crossing_conflicts_intro').'<br>'
                                .'<ul style="margin:4px 0 0 14px;padding:0;">'.implode('', $rows).'</ul>'
                            );

                            Notification::make()
                                ->danger()
                                ->title(__('railsky.infrastructure.train_path_order.messages.crossing_conflicts_found'))
                                ->body($body)
                                ->actions([
                                    Actions\Action::make('export_anyway')
                                        ->label(__('railsky.infrastructure.train_path_order.labels.export_anyway'))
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
