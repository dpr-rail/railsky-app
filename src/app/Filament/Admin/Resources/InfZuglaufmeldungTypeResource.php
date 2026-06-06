<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfZuglaufmeldungTypeResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfZuglaufmeldungType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfZuglaufmeldungTypeResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = InfZuglaufmeldungType::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?int $navigationSort = 50;

    public static function getNavigationLabel(): string
    {
        return 'ZLM-Typen';
    }

    public static function getLabel(): string
    {
        return 'ZLM-Typ';
    }

    public static function getPluralLabel(): string
    {
        return 'ZLM-Typen';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.settings');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('ZLM-Typ-Code')->schema([
                Grid::make(3)->schema([
                    Forms\Components\TextInput::make('code')
                        ->label('Code')
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('zmb_code')
                        ->label('Code Zugmeldebuch')
                        ->maxLength(10)
                        ->nullable()
                        ->placeholder('z.B. Fe, Ak, Ve')
                        ->helperText('Kürzel im Zugmeldebuch (ZLB-Modul)'),
                    Forms\Components\TextInput::make('sort_order')
                        ->label('Reihenfolge')
                        ->numeric()
                        ->default(0),
                ]),
                Forms\Components\TextInput::make('label')
                    ->label('Bezeichnung')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]),
            Section::make('Automatische Zuordnung')->schema([
                Forms\Components\Toggle::make('use_for_regular')
                    ->label('Für Regelfall (kein Kreuzung/Überholung)'),
                Forms\Components\Toggle::make('use_for_crossing')
                    ->label('Für Kreuzung'),
                Forms\Components\Toggle::make('use_for_overtaking')
                    ->label('Für Überholung'),
                Forms\Components\Toggle::make('is_active')
                    ->label('Aktiv')
                    ->default(true),
            ]),
            Section::make('ZLB-Verhalten')->schema([
                Forms\Components\Toggle::make('is_station_release')
                    ->label('Streckenabschnitt freimelden (wie Vm)')
                    ->helperText('Wenn aktiv, wird beim Speichern dieser Meldung der Streckenabschnitt an der Betriebsstelle freigegeben — z.B. für Abstellmeldung.')
                    ->default(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Code')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('zmb_code')->label('ZMB-Code')->placeholder('—'),
                Tables\Columns\TextColumn::make('label')->label('Bezeichnung')->searchable(),
                Tables\Columns\IconColumn::make('use_for_regular')->label('Regelfall')->boolean(),
                Tables\Columns\IconColumn::make('use_for_crossing')->label('Kreuzung')->boolean(),
                Tables\Columns\IconColumn::make('use_for_overtaking')->label('Überholung')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label('#')->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label('Aktiv')->boolean(),
                Tables\Columns\IconColumn::make('is_station_release')->label('Frei (wie Vm)')->boolean(),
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
            'index' => Pages\ListInfZuglaufmeldungTypes::route('/'),
            'create' => Pages\CreateInfZuglaufmeldungType::route('/create'),
            'edit' => Pages\EditInfZuglaufmeldungType::route('/{record}/edit'),
        ];
    }
}
