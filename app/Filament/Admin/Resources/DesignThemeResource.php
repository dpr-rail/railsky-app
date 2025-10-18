<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\DesignThemeResource\Pages;
use App\Models\DesignTheme;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;

class DesignThemeResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = DesignTheme::class;
    protected static ?string $requiredModule = null;
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-paint-brush";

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
                Tabs::make('Design Theme')
                    ->tabs([
                        Tabs\Tab::make('Grundeinstellungen')
                            ->schema([
                                Section::make('Theme Details')
                                    ->schema([
                                        Forms\Components\TextInput::make('name')
                                            ->label('Name')
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\Textarea::make('description')
                                            ->label('Beschreibung')
                                            ->rows(3),
                                        Forms\Components\Select::make('theme_type')
                                            ->label('Theme-Typ')
                                            ->options(DesignTheme::THEME_TYPES)
                                            ->required()
                                            ->default('light'),
                                        Forms\Components\Toggle::make('is_active')
                                            ->label('Aktiv')
                                            ->default(true),
                                        Forms\Components\Toggle::make('is_default')
                                            ->label('Standard-Theme'),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make('Farben')
                            ->schema([
                                Section::make('Hauptfarben')
                                    ->schema([
                                        Forms\Components\ColorPicker::make('primary_color')
                                            ->label('Primärfarbe')
                                            ->hex(),
                                        Forms\Components\ColorPicker::make('secondary_color')
                                            ->label('Sekundärfarbe')
                                            ->hex(),
                                        Forms\Components\ColorPicker::make('accent_color')
                                            ->label('Akzentfarbe')
                                            ->hex(),
                                    ])->columns(3),

                                Section::make('Hintergrundfarben')
                                    ->schema([
                                        Forms\Components\ColorPicker::make('background_color')
                                            ->label('Hintergrundfarbe')
                                            ->hex(),
                                        Forms\Components\ColorPicker::make('text_color')
                                            ->label('Textfarbe')
                                            ->hex(),
                                        Forms\Components\ColorPicker::make('sidebar_color')
                                            ->label('Sidebar-Farbe')
                                            ->hex(),
                                        Forms\Components\ColorPicker::make('header_color')
                                            ->label('Header-Farbe')
                                            ->hex(),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make('Logos & Assets')
                            ->schema([
                                Section::make('Logos')
                                    ->schema([
                                        Forms\Components\FileUpload::make('logo_path')
                                            ->label('Logo')
                                            ->image()
                                            ->directory('logos')
                                            ->acceptedFileTypes(['image/png', 'image/jpg', 'image/jpeg', 'image/svg+xml']),
                                        Forms\Components\FileUpload::make('favicon_path')
                                            ->label('Favicon')
                                            ->image()
                                            ->directory('favicons')
                                            ->acceptedFileTypes(['image/png', 'image/ico', 'image/svg+xml']),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make('Custom CSS')
                            ->schema([
                                Section::make('Erweiterte Anpassungen')
                                    ->schema([
                                        Forms\Components\Textarea::make('custom_css')
                                            ->label('Custom CSS')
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
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\SelectColumn::make('theme_type')
                    ->label('Typ')
                    ->options(DesignTheme::THEME_TYPES),
                Tables\Columns\ColorColumn::make('primary_color')
                    ->label('Primärfarbe'),
                Tables\Columns\ColorColumn::make('secondary_color')
                    ->label('Sekundärfarbe'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktiv')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_default')
                    ->label('Standard')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt am')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('theme_type')
                    ->label('Theme-Typ')
                    ->options(DesignTheme::THEME_TYPES),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Aktiv'),
                Tables\Filters\TernaryFilter::make('is_default')
                    ->label('Standard'),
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