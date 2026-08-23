<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SeverityLevelResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\SeverityLevel;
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

class SeverityLevelResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = SeverityLevel::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 12;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.severity_level.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.severity_level.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.severity_level.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.severity_level_details'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(t('railsky.labels.name_english'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label(t('railsky.labels.name_german'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->label(t('railsky.labels.code'))
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Textarea::make('description')
                            ->label(t('railsky.fields.description'))
                            ->rows(3),
                        Forms\Components\Textarea::make('description_de')
                            ->label(t('railsky.labels.description_german'))
                            ->rows(3),
                        Forms\Components\ColorPicker::make('color')
                            ->label(t('railsky.labels.color'))
                            ->hex(),
                        Forms\Components\TextInput::make('level')
                            ->label(t('railsky.labels.level'))
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(10),
                        Forms\Components\Toggle::make('requires_immediate_action')
                            ->label(t('railsky.labels.requires_immediate_action')),
                        Forms\Components\Toggle::make('requires_notification')
                            ->label(t('railsky.labels.requires_notification')),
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
                Tables\Columns\TextColumn::make('display_name')
                    ->label(t('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),
                Tables\Columns\TextColumn::make('code')
                    ->label(t('railsky.labels.code'))
                    ->searchable(),
                Tables\Columns\ColorColumn::make('color')
                    ->label(t('railsky.labels.color')),
                Tables\Columns\TextColumn::make('level')
                    ->label(t('railsky.labels.level'))
                    ->sortable(),
                Tables\Columns\IconColumn::make('requires_immediate_action')
                    ->label(t('railsky.labels.immediate_action_short'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('requires_notification')
                    ->label(t('railsky.labels.notification_short'))
                    ->boolean(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label(t('railsky.fields.active')),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label(t('railsky.labels.order_short'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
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
            'index' => Pages\ListSeverityLevels::route('/'),
            'create' => Pages\CreateSeverityLevel::route('/create'),
            'view' => Pages\ViewSeverityLevel::route('/{record}'),
            'edit' => Pages\EditSeverityLevel::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }
}
