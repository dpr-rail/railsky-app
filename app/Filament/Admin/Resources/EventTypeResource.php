<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EventTypeResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\EventType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EventTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = EventType::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 9;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.event_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.event_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.event_type.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.event_type_details'))
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label(t('railsky.labels.code'))
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('category')
                            ->label(t('railsky.labels.category'))
                            ->options([
                                'A' => __('railsky.options.event_category.accidents'),
                                'B' => __('railsky.options.event_category.operational_incidents'),
                                'C' => __('railsky.options.event_category.system_performance'),
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('broader')
                            ->label(t('railsky.labels.broader'))
                            ->maxLength(50)
                            ->helperText(t('railsky.help.parent_code_hierarchy')),

                        Forms\Components\TextInput::make('name')
                            ->label(t('railsky.labels.name_english'))
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('name_de')
                            ->label(t('railsky.labels.name_german'))
                            ->maxLength(255),

                        Forms\Components\Textarea::make('description')
                            ->label(t('railsky.labels.description_english'))
                            ->rows(3),

                        Forms\Components\Textarea::make('description_de')
                            ->label(t('railsky.labels.description_german'))
                            ->rows(3),

                        Forms\Components\ColorPicker::make('color')
                            ->label(t('railsky.labels.color'))
                            ->hex()
                            ->default('#6B7280'),

                        Forms\Components\Toggle::make('is_active')
                            ->label(t('railsky.fields.active'))
                            ->default(true),

                        Forms\Components\Toggle::make('requires_immediate_notification')
                            ->label(t('railsky.labels.requires_immediate_notification')),

                        Forms\Components\Select::make('default_severity_level_id')
                            ->label(t('railsky.labels.default_severity_level'))
                            ->relationship('defaultSeverityLevel', 'name')
                            ->searchable()
                            ->preload(),

                        Forms\Components\TextInput::make('sort_order')
                            ->label(t('railsky.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(t('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('category')
                    ->label(t('railsky.labels.category'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'A' => 'danger',
                        'B' => 'warning',
                        'C' => 'primary',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'A' => __('railsky.options.event_category.accidents'),
                        'B' => __('railsky.options.event_category.operational_incidents'),
                        'C' => __('railsky.options.event_category.system_performance'),
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('name')
                    ->label(t('railsky.labels.name_en_short'))
                    ->searchable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('name_de')
                    ->label(t('railsky.labels.name_de_short'))
                    ->searchable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('broader')
                    ->label(t('railsky.labels.broader'))
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\ColorColumn::make('color')
                    ->label(t('railsky.labels.color')),

                Tables\Columns\BooleanColumn::make('is_active')
                    ->label(t('railsky.fields.active')),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label(t('railsky.labels.order_short'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),

                Tables\Filters\SelectFilter::make('category')
                    ->label(t('railsky.labels.category'))
                    ->options([
                        'A' => __('railsky.options.event_category.accidents'),
                        'B' => __('railsky.options.event_category.operational_incidents'),
                        'C' => __('railsky.options.event_category.system_performance'),
                    ]),

                Tables\Filters\SelectFilter::make('is_active')
                    ->label(t('railsky.fields.status'))
                    ->options([
                        '1' => __('railsky.options.status.active'),
                        '0' => __('railsky.options.status.inactive'),
                    ]),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    Actions\RestoreBulkAction::make(),
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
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
            'index' => Pages\ListEventTypes::route('/'),
            'create' => Pages\CreateEventType::route('/create'),
            'view' => Pages\ViewEventType::route('/{record}'),
            'edit' => Pages\EditEventType::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }
}
