<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTimetableLocationMessageResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfElement;
use App\Models\InfTimetableLocationMessage;
use App\Models\InfZuglaufmeldungType;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfTimetableLocationMessageResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = InfTimetableLocationMessage::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?int $navigationSort = 55;

    public static function getNavigationLabel(): string
    {
        return 'ZLM-Vorlagen';
    }

    public static function getLabel(): string
    {
        return 'ZLM-Vorlage';
    }

    public static function getPluralLabel(): string
    {
        return 'ZLM-Vorlagen';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.settings');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('ZLM-Vorlage pro Betriebsstelle')->schema([
                Forms\Components\Select::make('element_id')
                    ->label('Betriebsstelle')
                    ->options(function () {
                        $line = app(InfLineAccessService::class)->getActiveLine();
                        if (! $line) {
                            return [];
                        }

                        return InfElement::where('line_id', $line->id)
                            ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
                            ->orderBy('km_from')
                            ->get()
                            ->mapWithKeys(fn ($e) => [$e->id => "{$e->code} – {$e->name}"]);
                    })
                    ->required()
                    ->searchable(),
                Grid::make(2)->schema([
                    Forms\Components\Select::make('direction')
                        ->label('Fahrtrichtung')
                        ->options([
                            InfTimetableLocationMessage::DIRECTION_ASCENDING => 'Aufsteigend (↑ km)',
                            InfTimetableLocationMessage::DIRECTION_DESCENDING => 'Absteigend (↓ km)',
                            InfTimetableLocationMessage::DIRECTION_BOTH => 'Beide Richtungen',
                        ])
                        ->required(),
                    Forms\Components\Select::make('zuglaufmeldung_type_id')
                        ->label('Standard ZLM-Typ')
                        ->options(InfZuglaufmeldungType::active()->orderBy('sort_order')->pluck('label', 'id'))
                        ->required()
                        ->searchable(),
                ]),
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('sort_order')
                        ->label('Reihenfolge')
                        ->numeric()
                        ->default(0),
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
                Tables\Columns\TextColumn::make('element.name')->label('Betriebsstelle')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('direction')
                    ->label('Richtung')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'ascending' => '↑ Aufsteigend',
                        'descending' => '↓ Absteigend',
                        'both' => '↕ Beide',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('zuglaufmeldungType.code')->label('ZLM-Code'),
                Tables\Columns\TextColumn::make('sort_order')->label('#')->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->defaultSort('element_id')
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
            'index' => Pages\ListInfTimetableLocationMessages::route('/'),
            'create' => Pages\CreateInfTimetableLocationMessage::route('/create'),
            'edit' => Pages\EditInfTimetableLocationMessage::route('/{record}/edit'),
        ];
    }
}
