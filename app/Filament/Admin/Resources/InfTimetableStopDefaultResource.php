<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTimetableStopDefaultResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfElement;
use App\Models\InfStopType;
use App\Models\InfTimetableStopDefault;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfTimetableStopDefaultResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = InfTimetableStopDefault::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?int $navigationSort = 56;

    public static function getNavigationLabel(): string
    {
        return 'Halt-Voreinstellungen';
    }

    public static function getLabel(): string
    {
        return 'Halt-Voreinstellung';
    }

    public static function getPluralLabel(): string
    {
        return 'Halt-Voreinstellungen';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.settings');
    }

    public static function form(Schema $schema): Schema
    {
        $elementOptions = function () {
            $line = app(InfLineAccessService::class)->getActiveLine();
            if (! $line) {
                return [];
            }

            return InfElement::where('line_id', $line->id)
                ->whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'))
                ->orderBy('km_from')
                ->get()
                ->mapWithKeys(fn ($e) => [$e->id => "{$e->code} – {$e->name}"]);
        };

        return $schema->schema([
            Section::make('Standard-Haltart und -Gleis je Betriebsstelle')->schema([
                Forms\Components\Select::make('element_id')
                    ->label('Betriebsstelle')
                    ->options($elementOptions)
                    ->required()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('default_platform', null)),

                Grid::make(3)->schema([
                    Forms\Components\Select::make('direction')
                        ->label('Fahrtrichtung')
                        ->options([
                            InfTimetableStopDefault::DIRECTION_ASCENDING => 'Aufsteigend (↑ km)',
                            InfTimetableStopDefault::DIRECTION_DESCENDING => 'Absteigend (↓ km)',
                            InfTimetableStopDefault::DIRECTION_BOTH => 'Beide Richtungen',
                        ])
                        ->required()
                        ->default(InfTimetableStopDefault::DIRECTION_BOTH),

                    Forms\Components\Select::make('stop_type_id')
                        ->label('Standard-Haltart')
                        ->options(
                            InfStopType::active()->orderBy('sort_order')->get()
                                ->mapWithKeys(fn ($t) => [$t->id => "{$t->code} – {$t->label_de}"])
                        )
                        ->nullable()
                        ->searchable()
                        ->placeholder('— keine —'),

                    Forms\Components\Select::make('default_platform')
                        ->label('Standard-Gleis')
                        ->placeholder('— kein Standard —')
                        ->nullable()
                        ->options(fn (Get $get) => InfElement::where('parent_id', (int) $get('element_id'))
                            ->whereHas('elementType', fn ($q) => $q->where('code', 'track'))
                            ->orderBy('code')
                            ->get()
                            ->mapWithKeys(fn ($t) => [$t->code => $t->code.($t->name ? " – {$t->name}" : '')])
                        )
                        ->searchable(),
                ]),

                Grid::make(2)->schema([
                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktiv')
                        ->default(true),
                    Forms\Components\TextInput::make('sort_order')
                        ->label('Reihenfolge')
                        ->numeric()
                        ->default(0),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where(
                'line_id', app(InfLineAccessService::class)->getActiveLine()?->id
            ))
            ->columns([
                Tables\Columns\TextColumn::make('element.code')
                    ->label('Bs-Kürzel')
                    ->sortable(),
                Tables\Columns\TextColumn::make('element.name')
                    ->label('Betriebsstelle')
                    ->searchable(),
                Tables\Columns\TextColumn::make('direction')
                    ->label('Richtung')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'ascending' => '↑ aufsteigend',
                        'descending' => '↓ absteigend',
                        'both' => '↕ beide',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('stopType.code')
                    ->label('Haltart')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('default_platform')
                    ->label('Gleis')
                    ->placeholder('—'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktiv')
                    ->boolean(),
            ])
            ->defaultSort('sort_order')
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
            'index' => Pages\ListInfTimetableStopDefaults::route('/'),
            'create' => Pages\CreateInfTimetableStopDefault::route('/create'),
            'edit' => Pages\EditInfTimetableStopDefault::route('/{record}/edit'),
        ];
    }
}
