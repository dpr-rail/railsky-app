<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EventFactorResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\EventFactor;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EventFactorResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = EventFactor::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 10;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.event_factor.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.event_factor.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.event_factor.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.event_factor_details'))
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label(t('railsky.labels.code'))
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('type')
                            ->label(t('railsky.labels.type'))
                            ->options([
                                'contributing' => __('railsky.options.event_factor_type.contributing'),
                                'systemic' => __('railsky.options.event_factor_type.systemic'),
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('broader')
                            ->label(t('railsky.labels.broader'))
                            ->maxLength(50)
                            ->helperText(t('railsky.help.parent_code_hierarchy')),

                        Forms\Components\TextInput::make('top_concept_of')
                            ->label(t('railsky.labels.top_concept_of'))
                            ->maxLength(50),

                        Forms\Components\TextInput::make('name')
                            ->label(t('railsky.labels.name_english'))
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('name_de')
                            ->label(t('railsky.labels.name_german'))
                            ->maxLength(255),

                        Forms\Components\Textarea::make('definition')
                            ->label(t('railsky.labels.definition_english'))
                            ->rows(4),

                        Forms\Components\Textarea::make('definition_de')
                            ->label(t('railsky.labels.definition_german'))
                            ->rows(4),

                        Forms\Components\ColorPicker::make('color')
                            ->label(t('railsky.labels.color'))
                            ->hex()
                            ->default('#6B7280'),

                        Forms\Components\Toggle::make('is_active')
                            ->label(t('railsky.fields.active'))
                            ->default(true),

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

                Tables\Columns\TextColumn::make('type')
                    ->label(t('railsky.labels.type'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'contributing' => 'success',
                        'systemic' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'contributing' => __('railsky.options.event_factor_type.contributing_short'),
                        'systemic' => __('railsky.options.event_factor_type.systemic_short'),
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

                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),

                Tables\Filters\SelectFilter::make('type')
                    ->label(t('railsky.labels.type'))
                    ->options([
                        'contributing' => __('railsky.options.event_factor_type.contributing_short'),
                        'systemic' => __('railsky.options.event_factor_type.systemic_short'),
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
                    Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('type', 'asc');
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
            'index' => Pages\ListEventFactors::route('/'),
            'create' => Pages\CreateEventFactor::route('/create'),
            'view' => Pages\ViewEventFactor::route('/{record}'),
            'edit' => Pages\EditEventFactor::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
