<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfLineResource\Pages;
use App\Filament\Admin\Resources\InfLineResource\RelationManagers;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfLine;
use App\Services\TrassenFlixSyncService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfLineResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = InfLine::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.resources.line.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.resources.line.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.resources.line.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.infrastructure');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.infrastructure.sections.line_details'))
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->placeholder('6100'),

                        Forms\Components\TextInput::make('name')
                            ->label(__('railsky.labels.name'))
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Hamburg - Berlin'),

                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.labels.description'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.technical_data'))
                    ->schema([
                        Forms\Components\TextInput::make('infrastructure_manager')
                            ->label(__('railsky.infrastructure.labels.infrastructure_manager'))
                            ->maxLength(255),

                        Forms\Components\Select::make('line_type')
                            ->label(__('railsky.infrastructure.labels.line_type'))
                            ->options([
                                'mainLine' => __('railsky.infrastructure.options.line_type.main_line'),
                                'branchLine' => __('railsky.infrastructure.options.line_type.branch_line'),
                                'connectingLine' => __('railsky.infrastructure.options.line_type.connecting_line'),
                                'industrialLine' => __('railsky.infrastructure.options.line_type.industrial_line'),
                            ]),

                        Forms\Components\TextInput::make('length_km')
                            ->label(__('railsky.infrastructure.labels.length_km'))
                            ->numeric()
                            ->step(0.001)
                            ->suffix('km')
                            ->helperText(t('railsky.infrastructure.help.length_auto_calculated')),
                    ])->columns(2),

                Section::make(__('railsky.infrastructure.sections.endpoints'))
                    ->schema([
                        Forms\Components\Select::make('begins_in_op_id')
                            ->label(__('railsky.infrastructure.labels.begins_in'))
                            ->relationship('beginsInOperationalPoint', 'name', fn ($query) => $query->whereNotNull('name'))
                            ->searchable()
                            ->preload()
                            ->helperText(t('railsky.infrastructure.help.select_operational_point')),

                        Forms\Components\Select::make('ends_in_op_id')
                            ->label(__('railsky.infrastructure.labels.ends_in'))
                            ->relationship('endsInOperationalPoint', 'name', fn ($query) => $query->whereNotNull('name'))
                            ->searchable()
                            ->preload()
                            ->helperText(t('railsky.infrastructure.help.select_operational_point')),
                    ])->columns(2),

                Section::make(__('railsky.sections.status_settings'))
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label(__('railsky.labels.is_active'))
                            ->default(true),
                    ]),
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

                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.labels.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('line_type')
                    ->label(__('railsky.infrastructure.labels.line_type'))
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'mainLine' => __('railsky.infrastructure.options.line_type.main_line'),
                        'branchLine' => __('railsky.infrastructure.options.line_type.branch_line'),
                        'connectingLine' => __('railsky.infrastructure.options.line_type.connecting_line'),
                        'industrialLine' => __('railsky.infrastructure.options.line_type.industrial_line'),
                        default => $state ?? '-',
                    })
                    ->toggleable(),

                Tables\Columns\TextColumn::make('effective_length_km')
                    ->label(__('railsky.infrastructure.labels.length_km'))
                    ->numeric(decimalPlaces: 3)
                    ->suffix(' km')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('elements_count')
                    ->label(__('railsky.infrastructure.labels.elements'))
                    ->counts('elements')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.labels.active'))
                    ->boolean(),

                Tables\Columns\IconColumn::make('trassenflix_route_id')
                    ->label('TF-Sync')
                    ->state(fn ($record) => (bool) $record->trassenflix_route_id)
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn ($record) => $record->trassenflix_route_id
                        ? 'TrassenFlix-Route-ID: '.$record->trassenflix_route_id
                        : 'Noch nicht nach TrassenFlix synchronisiert'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.labels.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('line_type')
                    ->label(__('railsky.infrastructure.labels.line_type'))
                    ->options([
                        'mainLine' => __('railsky.infrastructure.options.line_type.main_line'),
                        'branchLine' => __('railsky.infrastructure.options.line_type.branch_line'),
                        'connectingLine' => __('railsky.infrastructure.options.line_type.connecting_line'),
                        'industrialLine' => __('railsky.infrastructure.options.line_type.industrial_line'),
                    ]),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('railsky.labels.active')),
            ])
            ->recordActions([
                Actions\Action::make('sync_to_trassenflix')
                    ->label('An TrassenFlix senden')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('warning')
                    ->action(function (InfLine $record) {
                        try {
                            $tenant = current_tenant();
                            $service = app(TrassenFlixSyncService::class);
                            $service->syncLine($record, $tenant);
                            $record->refresh();
                            if ($record->trassenflix_route_id) {
                                // Only sync Betriebsstellen (operational_point type)
                                $service->getOperationalPointElements($record->id)->each(
                                    fn ($el) => $service->syncElement($el, $record->trassenflix_route_id, $tenant)
                                );
                            }
                            Notification::make()->success()
                                ->title(__('railsky.infrastructure.line.messages.synced_title'))
                                ->body(__('railsky.infrastructure.line.messages.synced_body', ['routeId' => $record->trassenflix_route_id ?? '–']))
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()->danger()->title(__('railsky.notifications.error'))->body($e->getMessage())->send();
                        }
                    }),
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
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
            RelationManagers\ElementsRelationManager::class,
            RelationManagers\UserAssignmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfLines::route('/'),
            'create' => Pages\CreateInfLine::route('/create'),
            'view' => Pages\ViewInfLine::route('/{record}'),
            'edit' => Pages\EditInfLine::route('/{record}/edit'),
        ];
    }
}
