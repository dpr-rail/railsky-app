<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfSpeedChartVersionResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfSpeedChartVersion;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InfSpeedChartVersionResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfSpeedChartVersion::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?int $navigationSort = 6;

    /**
     * Filter versions by active line from session.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $lineAccessService = app(InfLineAccessService::class);
        $activeLine = $lineAccessService->getActiveLine();

        if ($activeLine) {
            $query->where('line_id', $activeLine->id);
        } else {
            // If no line selected, show only versions from accessible lines
            $accessibleLineIds = $lineAccessService->getAccessibleLines()->pluck('id');
            $query->whereIn('line_id', $accessibleLineIds);
        }

        return $query;
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.speed_chart.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.speed_chart.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.speed_chart.plural_label');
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

                Section::make(__('railsky.infrastructure.speed_chart.sections.version_details'))
                    ->schema([
                        Forms\Components\Select::make('direction')
                            ->label(__('railsky.infrastructure.speed_restrictions.labels.direction'))
                            ->options([
                                InfSpeedChartVersion::DIRECTION_ASCENDING => __('railsky.infrastructure.speed_restrictions.direction.ascending'),
                                InfSpeedChartVersion::DIRECTION_DESCENDING => __('railsky.infrastructure.speed_restrictions.direction.descending'),
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('version_code')
                            ->label(__('railsky.infrastructure.speed_chart.labels.version_code'))
                            ->required()
                            ->maxLength(50)
                            ->placeholder('2025-01')
                            ->helperText(__('railsky.infrastructure.speed_chart.help.version_code')),

                        Forms\Components\Select::make('status')
                            ->label(__('railsky.labels.status'))
                            ->options([
                                InfSpeedChartVersion::STATUS_DRAFT => __('railsky.infrastructure.speed_chart.status.draft'),
                                InfSpeedChartVersion::STATUS_ACTIVE => __('railsky.infrastructure.speed_chart.status.active'),
                                InfSpeedChartVersion::STATUS_ARCHIVED => __('railsky.infrastructure.speed_chart.status.archived'),
                            ])
                            ->default(InfSpeedChartVersion::STATUS_DRAFT)
                            ->disabled()
                            ->dehydrated(),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.speed_chart.sections.validity'))
                    ->schema([
                        Forms\Components\DatePicker::make('valid_from')
                            ->label(__('railsky.labels.valid_from'))
                            ->required()
                            ->default(now()),

                        Forms\Components\DatePicker::make('valid_to')
                            ->label(__('railsky.labels.valid_to'))
                            ->helperText(__('railsky.infrastructure.speed_chart.help.valid_to')),
                    ])->columns(2),

                Section::make(__('railsky.labels.notes'))
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label(__('railsky.labels.notes'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->collapsible(),

                Section::make(__('railsky.infrastructure.speed_chart.sections.generation_info'))
                    ->schema([
                        Forms\Components\Placeholder::make('generated_at_display')
                            ->label(__('railsky.infrastructure.speed_chart.labels.generated_at'))
                            ->content(fn (?InfSpeedChartVersion $record): string => $record?->generated_at?->format('d.m.Y H:i:s') ?? '-'),

                        Forms\Components\Placeholder::make('generated_by_display')
                            ->label(__('railsky.infrastructure.speed_chart.labels.generated_by'))
                            ->content(fn (?InfSpeedChartVersion $record): string => $record?->generatedBy?->name ?? '-'),

                        Forms\Components\Placeholder::make('entries_count_display')
                            ->label(__('railsky.infrastructure.speed_chart.labels.entries_count'))
                            ->content(fn (?InfSpeedChartVersion $record): string => $record?->has_generated_data
                                ? (string) count($record->generated_data['entries'] ?? [])
                                : '-'),
                    ])
                    ->columns(3)
                    ->visible(fn (?InfSpeedChartVersion $record): bool => $record !== null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('direction')
                    ->label(__('railsky.infrastructure.speed_restrictions.labels.direction'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        InfSpeedChartVersion::DIRECTION_ASCENDING => __('railsky.infrastructure.speed_restrictions.direction.ascending'),
                        InfSpeedChartVersion::DIRECTION_DESCENDING => __('railsky.infrastructure.speed_restrictions.direction.descending'),
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        InfSpeedChartVersion::DIRECTION_ASCENDING => 'info',
                        InfSpeedChartVersion::DIRECTION_DESCENDING => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('version_code')
                    ->label(__('railsky.infrastructure.speed_chart.labels.version_code'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('railsky.labels.status'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        InfSpeedChartVersion::STATUS_DRAFT => __('railsky.infrastructure.speed_chart.status.draft'),
                        InfSpeedChartVersion::STATUS_ACTIVE => __('railsky.infrastructure.speed_chart.status.active'),
                        InfSpeedChartVersion::STATUS_ARCHIVED => __('railsky.infrastructure.speed_chart.status.archived'),
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        InfSpeedChartVersion::STATUS_DRAFT => 'gray',
                        InfSpeedChartVersion::STATUS_ACTIVE => 'success',
                        InfSpeedChartVersion::STATUS_ARCHIVED => 'warning',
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

                Tables\Columns\IconColumn::make('has_generated_data')
                    ->label(__('railsky.infrastructure.speed_chart.labels.generated'))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('generated_at')
                    ->label(__('railsky.infrastructure.speed_chart.labels.generated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.labels.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('railsky.labels.status'))
                    ->options([
                        InfSpeedChartVersion::STATUS_DRAFT => __('railsky.infrastructure.speed_chart.status.draft'),
                        InfSpeedChartVersion::STATUS_ACTIVE => __('railsky.infrastructure.speed_chart.status.active'),
                        InfSpeedChartVersion::STATUS_ARCHIVED => __('railsky.infrastructure.speed_chart.status.archived'),
                    ]),

                Tables\Filters\SelectFilter::make('direction')
                    ->label(__('railsky.infrastructure.speed_restrictions.labels.direction'))
                    ->options([
                        InfSpeedChartVersion::DIRECTION_ASCENDING => __('railsky.infrastructure.speed_restrictions.direction.ascending'),
                        InfSpeedChartVersion::DIRECTION_DESCENDING => __('railsky.infrastructure.speed_restrictions.direction.descending'),
                    ]),

                Tables\Filters\TernaryFilter::make('has_generated_data')
                    ->label(__('railsky.infrastructure.speed_chart.labels.generated'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('generated_data'),
                        false: fn (Builder $query) => $query->whereNull('generated_data'),
                    ),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),

                // Generate action
                Actions\Action::make('generate')
                    ->label(__('railsky.infrastructure.speed_chart.actions.generate'))
                    ->icon('heroicon-o-cog')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading(__('railsky.infrastructure.speed_chart.actions.generate'))
                    ->modalDescription(__('railsky.infrastructure.speed_chart.confirm.generate'))
                    ->action(function (InfSpeedChartVersion $record): void {
                        $record->generate(auth()->user());
                        Notification::make()
                            ->title(__('railsky.infrastructure.speed_chart.notifications.generated'))
                            ->success()
                            ->send();
                    }),

                // View VzG action
                Actions\Action::make('viewChart')
                    ->label(__('railsky.infrastructure.speed_chart.actions.view'))
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->visible(fn (InfSpeedChartVersion $record): bool => $record->has_generated_data)
                    ->url(fn (InfSpeedChartVersion $record): string => route('filament.admin.pages.speed-chart-view', ['version_id' => $record->id])),

                // Activate action
                Actions\Action::make('activate')
                    ->label(__('railsky.infrastructure.speed_chart.actions.activate'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (InfSpeedChartVersion $record): bool => $record->status !== InfSpeedChartVersion::STATUS_ACTIVE && $record->has_generated_data)
                    ->requiresConfirmation()
                    ->modalHeading(__('railsky.infrastructure.speed_chart.actions.activate'))
                    ->modalDescription(__('railsky.infrastructure.speed_chart.confirm.activate'))
                    ->action(function (InfSpeedChartVersion $record): void {
                        $record->activate();
                        Notification::make()
                            ->title(__('railsky.infrastructure.speed_chart.notifications.activated'))
                            ->success()
                            ->send();
                    }),

                // Archive action
                Actions\Action::make('archive')
                    ->label(__('railsky.infrastructure.speed_chart.actions.archive'))
                    ->icon('heroicon-o-archive-box')
                    ->color('warning')
                    ->visible(fn (InfSpeedChartVersion $record): bool => $record->status === InfSpeedChartVersion::STATUS_ACTIVE)
                    ->requiresConfirmation()
                    ->modalHeading(__('railsky.infrastructure.speed_chart.actions.archive'))
                    ->modalDescription(__('railsky.infrastructure.speed_chart.confirm.archive'))
                    ->action(function (InfSpeedChartVersion $record): void {
                        $record->archive();
                        Notification::make()
                            ->title(__('railsky.infrastructure.speed_chart.notifications.archived'))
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
            'index' => Pages\ListInfSpeedChartVersions::route('/'),
            'create' => Pages\CreateInfSpeedChartVersion::route('/create'),
            'view' => Pages\ViewInfSpeedChartVersion::route('/{record}'),
            'edit' => Pages\EditInfSpeedChartVersion::route('/{record}/edit'),
        ];
    }
}
