<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfSpeedRestrictionResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfElement;
use App\Models\InfRestrictionIcon;
use App\Models\InfSpeedRestriction;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InfSpeedRestrictionResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfSpeedRestriction::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?int $navigationSort = 5;

    /**
     * Filter restrictions by active line from session.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $lineAccessService = app(InfLineAccessService::class);
        $activeLine = $lineAccessService->getActiveLine();

        if ($activeLine) {
            $query->where('line_id', $activeLine->id);
        } else {
            // If no line selected, show only restrictions from accessible lines
            $accessibleLineIds = $lineAccessService->getAccessibleLines()->pluck('id');
            $query->whereIn('line_id', $accessibleLineIds);
        }

        return $query;
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.speed_restrictions.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.speed_restrictions.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.speed_restrictions.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.infrastructure');
    }

    public static function form(Schema $schema): Schema
    {
        $lineAccessService = app(InfLineAccessService::class);
        $activeLine = $lineAccessService->getActiveLine();

        return $schema
            ->schema([
                // Hidden line_id - automatically set from active line in session
                Forms\Components\Hidden::make('line_id')
                    ->default($activeLine?->id),

                Section::make(__('railsky.infrastructure.speed_restrictions.sections.location'))
                    ->schema([
                        Forms\Components\Select::make('direction')
                            ->label(__('railsky.infrastructure.speed_restrictions.labels.direction'))
                            ->options([
                                InfSpeedRestriction::DIRECTION_ASCENDING => __('railsky.infrastructure.speed_restrictions.direction.ascending'),
                                InfSpeedRestriction::DIRECTION_DESCENDING => __('railsky.infrastructure.speed_restrictions.direction.descending'),
                                InfSpeedRestriction::DIRECTION_BOTH => __('railsky.infrastructure.speed_restrictions.direction.both'),
                                InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT => __('railsky.infrastructure.speed_restrictions.direction.operational_point'),
                            ])
                            ->default(InfSpeedRestriction::DIRECTION_BOTH)
                            ->required()
                            ->live(),

                        Forms\Components\Select::make('element_id')
                            ->label(fn (Get $get) => $get('direction') === InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT
                                ? __('railsky.infrastructure.speed_restrictions.labels.operational_point')
                                : __('railsky.infrastructure.speed_restrictions.labels.linked_element'))
                            ->options(function (Get $get) use ($activeLine) {
                                if (! $activeLine) {
                                    return [];
                                }
                                $query = InfElement::where('line_id', $activeLine->id);

                                // For operational_point direction, only show operational points
                                if ($get('direction') === InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT) {
                                    $query->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'));
                                }

                                return $query->orderBy('km_from')
                                    ->get()
                                    ->mapWithKeys(fn ($el) => [$el->id => sprintf('km %.3f - %s', $el->km_from, $el->name ?: $el->code)]);
                            })
                            ->searchable()
                            ->preload()
                            ->required(fn (Get $get) => $get('direction') === InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT)
                            ->visible(fn (Get $get) => $get('direction') === InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT
                                || $get('element_id') !== null)
                            ->helperText(fn (Get $get) => $get('direction') === InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT
                                ? __('railsky.infrastructure.speed_restrictions.help.operational_point')
                                : __('railsky.infrastructure.speed_restrictions.help.linked_element')),

                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->maxLength(50)
                            ->placeholder('La 1/2025'),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.speed_restrictions.sections.km_range'))
                    ->schema([
                        Forms\Components\TextInput::make('km_from')
                            ->label(__('railsky.infrastructure.labels.km_from'))
                            ->numeric()
                            ->step(0.001)
                            ->suffix('km')
                            ->required(fn (Get $get) => $get('direction') !== InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT),

                        Forms\Components\TextInput::make('km_to')
                            ->label(__('railsky.infrastructure.labels.km_to'))
                            ->numeric()
                            ->step(0.001)
                            ->suffix('km')
                            ->required(fn (Get $get) => $get('direction') !== InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT),
                    ])
                    ->columns(2)
                    ->visible(fn (Get $get) => $get('direction') !== InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT),

                Section::make(__('railsky.infrastructure.speed_restrictions.sections.restriction_details'))
                    ->schema([
                        Forms\Components\Select::make('restriction_type')
                            ->label(__('railsky.infrastructure.speed_restrictions.labels.restriction_type'))
                            ->options([
                                InfSpeedRestriction::TYPE_SPEED => __('railsky.infrastructure.speed_restrictions.type.speed'),
                                InfSpeedRestriction::TYPE_INFORMATION => __('railsky.infrastructure.speed_restrictions.type.information'),
                                InfSpeedRestriction::TYPE_WARNING => __('railsky.infrastructure.speed_restrictions.type.warning'),
                            ])
                            ->default(InfSpeedRestriction::TYPE_SPEED)
                            ->required()
                            ->live(),

                        Forms\Components\TextInput::make('speed_kmh')
                            ->label(__('railsky.infrastructure.speed_restrictions.labels.speed_kmh'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(300)
                            ->suffix('km/h')
                            ->visible(fn (Get $get) => $get('restriction_type') === InfSpeedRestriction::TYPE_SPEED)
                            ->required(fn (Get $get) => $get('restriction_type') === InfSpeedRestriction::TYPE_SPEED),

                        Forms\Components\Toggle::make('is_signaled')
                            ->label(__('railsky.infrastructure.speed_restrictions.labels.is_signaled'))
                            ->helperText(__('railsky.infrastructure.speed_restrictions.help.is_signaled'))
                            ->default(true)
                            ->visible(fn (Get $get) => $get('restriction_type') === InfSpeedRestriction::TYPE_SPEED),

                        Forms\Components\Select::make('icon_code')
                            ->label(__('railsky.infrastructure.speed_restrictions.labels.icon'))
                            ->options(fn () => InfRestrictionIcon::orderBy('sort_order')
                                ->get()
                                ->mapWithKeys(fn ($icon) => [$icon->code => $icon->name])
                            )
                            ->searchable()
                            ->preload(),

                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.labels.description'))
                            ->rows(2)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('reason')
                            ->label(__('railsky.infrastructure.speed_restrictions.labels.reason'))
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText(__('railsky.infrastructure.speed_restrictions.help.reason')),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.speed_restrictions.sections.validity'))
                    ->schema([
                        Forms\Components\DateTimePicker::make('valid_from')
                            ->label(__('railsky.labels.valid_from'))
                            ->seconds(false)
                            ->default(now()->startOfDay())
                            ->helperText(__('railsky.infrastructure.speed_restrictions.help.valid_from_time')),

                        Forms\Components\DateTimePicker::make('valid_to')
                            ->label(__('railsky.labels.valid_to'))
                            ->seconds(false)
                            ->helperText(__('railsky.infrastructure.speed_restrictions.help.valid_to_time')),

                        Forms\Components\Select::make('status')
                            ->label(__('railsky.labels.status'))
                            ->options([
                                InfSpeedRestriction::STATUS_DRAFT => __('railsky.infrastructure.speed_restrictions.status.draft'),
                                InfSpeedRestriction::STATUS_PENDING => __('railsky.infrastructure.speed_restrictions.status.pending_approval'),
                                InfSpeedRestriction::STATUS_APPROVED => __('railsky.infrastructure.speed_restrictions.status.approved'),
                                InfSpeedRestriction::STATUS_ACTIVE => __('railsky.infrastructure.speed_restrictions.status.active'),
                                InfSpeedRestriction::STATUS_LIFTED => __('railsky.infrastructure.speed_restrictions.status.lifted'),
                            ])
                            ->default(InfSpeedRestriction::STATUS_DRAFT)
                            ->disabled()
                            ->dehydrated(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('km_range')
                    ->label(__('railsky.infrastructure.speed_restrictions.labels.km_range'))
                    ->sortable(['km_from']),

                Tables\Columns\TextColumn::make('direction')
                    ->label(__('railsky.infrastructure.speed_restrictions.labels.direction'))
                    ->formatStateUsing(fn (string $state, $record): string => match ($state) {
                        InfSpeedRestriction::DIRECTION_ASCENDING => __('railsky.infrastructure.speed_restrictions.direction.ascending'),
                        InfSpeedRestriction::DIRECTION_DESCENDING => __('railsky.infrastructure.speed_restrictions.direction.descending'),
                        InfSpeedRestriction::DIRECTION_BOTH => __('railsky.infrastructure.speed_restrictions.direction.both'),
                        InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT => $record->element?->name ?? __('railsky.infrastructure.speed_restrictions.direction.operational_point'),
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        InfSpeedRestriction::DIRECTION_ASCENDING => 'info',
                        InfSpeedRestriction::DIRECTION_DESCENDING => 'warning',
                        InfSpeedRestriction::DIRECTION_BOTH => 'success',
                        InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT => 'purple',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('speed_display')
                    ->label(__('railsky.infrastructure.speed_restrictions.labels.speed_kmh'))
                    ->sortable(['speed_kmh']),

                Tables\Columns\TextColumn::make('restriction_type')
                    ->label(__('railsky.infrastructure.speed_restrictions.labels.restriction_type'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        InfSpeedRestriction::TYPE_SPEED => __('railsky.infrastructure.speed_restrictions.type.speed'),
                        InfSpeedRestriction::TYPE_INFORMATION => __('railsky.infrastructure.speed_restrictions.type.information'),
                        InfSpeedRestriction::TYPE_WARNING => __('railsky.infrastructure.speed_restrictions.type.warning'),
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        InfSpeedRestriction::TYPE_SPEED => 'danger',
                        InfSpeedRestriction::TYPE_INFORMATION => 'info',
                        InfSpeedRestriction::TYPE_WARNING => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('railsky.labels.status'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        InfSpeedRestriction::STATUS_DRAFT => __('railsky.infrastructure.speed_restrictions.status.draft'),
                        InfSpeedRestriction::STATUS_PENDING => __('railsky.infrastructure.speed_restrictions.status.pending_approval'),
                        InfSpeedRestriction::STATUS_APPROVED => __('railsky.infrastructure.speed_restrictions.status.approved'),
                        InfSpeedRestriction::STATUS_ACTIVE => __('railsky.infrastructure.speed_restrictions.status.active'),
                        InfSpeedRestriction::STATUS_LIFTED => __('railsky.infrastructure.speed_restrictions.status.lifted'),
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        InfSpeedRestriction::STATUS_DRAFT => 'gray',
                        InfSpeedRestriction::STATUS_PENDING => 'warning',
                        InfSpeedRestriction::STATUS_APPROVED => 'info',
                        InfSpeedRestriction::STATUS_ACTIVE => 'success',
                        InfSpeedRestriction::STATUS_LIFTED => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('valid_from')
                    ->label(__('railsky.labels.valid_from'))
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('valid_to')
                    ->label(__('railsky.labels.valid_to'))
                    ->date()
                    ->sortable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.labels.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('km_from')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('railsky.labels.status'))
                    ->options([
                        InfSpeedRestriction::STATUS_DRAFT => __('railsky.infrastructure.speed_restrictions.status.draft'),
                        InfSpeedRestriction::STATUS_PENDING => __('railsky.infrastructure.speed_restrictions.status.pending_approval'),
                        InfSpeedRestriction::STATUS_APPROVED => __('railsky.infrastructure.speed_restrictions.status.approved'),
                        InfSpeedRestriction::STATUS_ACTIVE => __('railsky.infrastructure.speed_restrictions.status.active'),
                        InfSpeedRestriction::STATUS_LIFTED => __('railsky.infrastructure.speed_restrictions.status.lifted'),
                    ])
                    ->multiple(),

                Tables\Filters\SelectFilter::make('direction')
                    ->label(__('railsky.infrastructure.speed_restrictions.labels.direction'))
                    ->options([
                        InfSpeedRestriction::DIRECTION_ASCENDING => __('railsky.infrastructure.speed_restrictions.direction.ascending'),
                        InfSpeedRestriction::DIRECTION_DESCENDING => __('railsky.infrastructure.speed_restrictions.direction.descending'),
                        InfSpeedRestriction::DIRECTION_BOTH => __('railsky.infrastructure.speed_restrictions.direction.both'),
                        InfSpeedRestriction::DIRECTION_OPERATIONAL_POINT => __('railsky.infrastructure.speed_restrictions.direction.operational_point'),
                    ]),

                Tables\Filters\SelectFilter::make('restriction_type')
                    ->label(__('railsky.infrastructure.speed_restrictions.labels.restriction_type'))
                    ->options([
                        InfSpeedRestriction::TYPE_SPEED => __('railsky.infrastructure.speed_restrictions.type.speed'),
                        InfSpeedRestriction::TYPE_INFORMATION => __('railsky.infrastructure.speed_restrictions.type.information'),
                        InfSpeedRestriction::TYPE_WARNING => __('railsky.infrastructure.speed_restrictions.type.warning'),
                    ]),

                Tables\Filters\TernaryFilter::make('currently_valid')
                    ->label(__('railsky.infrastructure.speed_restrictions.filters.currently_valid'))
                    ->queries(
                        true: fn (Builder $query) => $query->currentlyValid(),
                        false: fn (Builder $query) => $query->where(function ($q) {
                            $today = now()->toDateString();
                            $q->where('valid_from', '>', $today)
                                ->orWhere('valid_to', '<', $today);
                        }),
                    ),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),

                // Submit for approval action
                Actions\Action::make('submitForApproval')
                    ->label(__('railsky.infrastructure.speed_restrictions.actions.submit_for_approval'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('info')
                    ->visible(fn (InfSpeedRestriction $record): bool => $record->status === InfSpeedRestriction::STATUS_DRAFT)
                    ->requiresConfirmation()
                    ->modalHeading(__('railsky.infrastructure.speed_restrictions.actions.submit_for_approval'))
                    ->modalDescription(__('railsky.infrastructure.speed_restrictions.confirm.submit_for_approval'))
                    ->action(function (InfSpeedRestriction $record): void {
                        $record->submitForApproval();
                        Notification::make()
                            ->title(__('railsky.infrastructure.speed_restrictions.notifications.submitted'))
                            ->success()
                            ->send();
                    }),

                // Approve action
                Actions\Action::make('approve')
                    ->label(__('railsky.infrastructure.speed_restrictions.actions.approve'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (InfSpeedRestriction $record): bool => $record->status === InfSpeedRestriction::STATUS_PENDING)
                    ->requiresConfirmation()
                    ->modalHeading(__('railsky.infrastructure.speed_restrictions.actions.approve'))
                    ->modalDescription(__('railsky.infrastructure.speed_restrictions.confirm.approve'))
                    ->action(function (InfSpeedRestriction $record): void {
                        $record->approve(auth()->user());
                        Notification::make()
                            ->title(__('railsky.infrastructure.speed_restrictions.notifications.approved'))
                            ->success()
                            ->send();
                    }),

                // Activate action
                Actions\Action::make('activate')
                    ->label(__('railsky.infrastructure.speed_restrictions.actions.activate'))
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->visible(fn (InfSpeedRestriction $record): bool => $record->status === InfSpeedRestriction::STATUS_APPROVED)
                    ->requiresConfirmation()
                    ->modalHeading(__('railsky.infrastructure.speed_restrictions.actions.activate'))
                    ->modalDescription(__('railsky.infrastructure.speed_restrictions.confirm.activate'))
                    ->action(function (InfSpeedRestriction $record): void {
                        $record->activate();
                        Notification::make()
                            ->title(__('railsky.infrastructure.speed_restrictions.notifications.activated'))
                            ->success()
                            ->send();
                    }),

                // Lift action
                Actions\Action::make('lift')
                    ->label(__('railsky.infrastructure.speed_restrictions.actions.lift'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (InfSpeedRestriction $record): bool => $record->status === InfSpeedRestriction::STATUS_ACTIVE)
                    ->form([
                        Forms\Components\Textarea::make('lift_reason')
                            ->label(__('railsky.infrastructure.speed_restrictions.labels.lift_reason'))
                            ->required()
                            ->rows(3),
                    ])
                    ->modalHeading(__('railsky.infrastructure.speed_restrictions.actions.lift'))
                    ->action(function (InfSpeedRestriction $record, array $data): void {
                        $record->lift(auth()->user(), $data['lift_reason']);
                        Notification::make()
                            ->title(__('railsky.infrastructure.speed_restrictions.notifications.lifted'))
                            ->success()
                            ->send();
                    }),

                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfSpeedRestrictions::route('/'),
            'create' => Pages\CreateInfSpeedRestriction::route('/create'),
            'view' => Pages\ViewInfSpeedRestriction::route('/{record}'),
            'edit' => Pages\EditInfSpeedRestriction::route('/{record}/edit'),
        ];
    }
}
