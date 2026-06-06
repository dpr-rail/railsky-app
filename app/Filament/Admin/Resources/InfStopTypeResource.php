<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfStopTypeResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfStopType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfStopTypeResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = InfStopType::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static ?int $navigationSort = 51;

    public static function getNavigationLabel(): string
    {
        return 'Haltarten';
    }

    public static function getLabel(): string
    {
        return 'Haltart';
    }

    public static function getPluralLabel(): string
    {
        return 'Haltarten';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.settings');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Haltart')->schema([
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('code')
                        ->label('Code (z.B. Hp, Bh, D)')
                        ->required()
                        ->maxLength(20)
                        ->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('sort_order')
                        ->label('Reihenfolge')
                        ->numeric()
                        ->default(0),
                ]),
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('label_de')
                        ->label('Bezeichnung (DE)')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('label_en')
                        ->label('Bezeichnung (EN)')
                        ->maxLength(255),
                ]),
                Grid::make(2)->schema([
                    Forms\Components\Toggle::make('show_in_buchfahrplan')
                        ->label('Im Buchfahrplan anzeigen')
                        ->default(true),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktiv')
                        ->default(true),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Code')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('label_de')->label('Bezeichnung DE')->searchable(),
                Tables\Columns\TextColumn::make('label_en')->label('Bezeichnung EN')->searchable(),
                Tables\Columns\IconColumn::make('show_in_buchfahrplan')->label('Buchfahrplan')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label('#')->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->actions([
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
            'index' => Pages\ListInfStopTypes::route('/'),
            'create' => Pages\CreateInfStopType::route('/create'),
            'edit' => Pages\EditInfStopType::route('/{record}/edit'),
        ];
    }
}
