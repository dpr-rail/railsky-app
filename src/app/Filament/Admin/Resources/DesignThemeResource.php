<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\DesignThemeResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\DesignTheme;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Table;

class DesignThemeResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = DesignTheme::class;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return false;
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paint-brush';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.design_theme.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.design_theme.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.design_theme.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.administration');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make(__('railsky.resources.design_theme.label'))
                    ->tabs([
                        Tabs\Tab::make(__('railsky.tabs.basic_settings'))
                            ->schema([
                                Section::make(__('railsky.sections.theme_details'))
                                    ->schema([
                                        Forms\Components\TextInput::make('name')
                                            ->label(__('railsky.labels.name'))
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\Textarea::make('description')
                                            ->label(__('railsky.labels.description'))
                                            ->rows(3),
                                        Forms\Components\Select::make('theme_type')
                                            ->label(__('railsky.labels.theme_type'))
                                            ->options(DesignTheme::THEME_TYPES)
                                            ->required()
                                            ->default('light'),
                                        Forms\Components\Toggle::make('is_active')
                                            ->label(__('railsky.labels.is_active'))
                                            ->default(true),
                                        Forms\Components\Toggle::make('is_default')
                                            ->label(__('railsky.labels.default_theme')),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.colors'))
                            ->schema([
                                Section::make(__('railsky.sections.main_colors'))
                                    ->schema([
                                        Forms\Components\ColorPicker::make('primary_color')
                                            ->label(__('railsky.labels.primary_color'))
                                            ->hex(),
                                        Forms\Components\ColorPicker::make('secondary_color')
                                            ->label(__('railsky.labels.secondary_color'))
                                            ->hex(),
                                        Forms\Components\ColorPicker::make('accent_color')
                                            ->label(__('railsky.labels.accent_color'))
                                            ->hex(),
                                    ])->columns(3),

                                Section::make(__('railsky.sections.background_colors'))
                                    ->schema([
                                        Forms\Components\ColorPicker::make('background_color')
                                            ->label(__('railsky.labels.background_color'))
                                            ->hex(),
                                        Forms\Components\ColorPicker::make('text_color')
                                            ->label(__('railsky.labels.text_color'))
                                            ->hex(),
                                        Forms\Components\ColorPicker::make('sidebar_color')
                                            ->label(__('railsky.labels.sidebar_color'))
                                            ->hex(),
                                        Forms\Components\ColorPicker::make('header_color')
                                            ->label(__('railsky.labels.header_color'))
                                            ->hex(),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.logos_assets'))
                            ->schema([
                                Section::make(__('railsky.sections.logos'))
                                    ->schema([
                                        Forms\Components\FileUpload::make('logo_path')
                                            ->label(__('railsky.labels.logo'))
                                            ->image()
                                            ->directory('logos')
                                            ->acceptedFileTypes(['image/png', 'image/jpg', 'image/jpeg', 'image/svg+xml']),
                                        Forms\Components\FileUpload::make('favicon_path')
                                            ->label(__('railsky.labels.favicon'))
                                            ->image()
                                            ->directory('favicons')
                                            ->acceptedFileTypes(['image/png', 'image/ico', 'image/svg+xml']),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.custom_css'))
                            ->schema([
                                Section::make(__('railsky.sections.advanced_customization'))
                                    ->schema([
                                        Forms\Components\Textarea::make('custom_css')
                                            ->label(__('railsky.labels.custom_css'))
                                            ->rows(10)
                                            ->helperText(__('railsky.help.additional_css_rules')),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.labels.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\SelectColumn::make('theme_type')
                    ->label(__('railsky.labels.type'))
                    ->options(DesignTheme::THEME_TYPES),
                Tables\Columns\ColorColumn::make('primary_color')
                    ->label(__('railsky.labels.primary_color')),
                Tables\Columns\ColorColumn::make('secondary_color')
                    ->label(__('railsky.labels.secondary_color')),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.labels.is_active'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_default')
                    ->label(__('railsky.labels.default'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.labels.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('theme_type')
                    ->label(__('railsky.labels.theme_type'))
                    ->options(DesignTheme::THEME_TYPES),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('railsky.labels.is_active')),
                Tables\Filters\TernaryFilter::make('is_default')
                    ->label(__('railsky.labels.default')),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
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
            'index' => Pages\ListDesignThemes::route('/'),
            'create' => Pages\CreateDesignTheme::route('/create'),
            'view' => Pages\ViewDesignTheme::route('/{record}'),
            'edit' => Pages\EditDesignTheme::route('/{record}/edit'),
        ];
    }

    // Removed getEloquentQuery - not needed as each tenant has their own database
}
