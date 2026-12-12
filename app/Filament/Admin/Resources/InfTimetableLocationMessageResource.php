<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTimetableLocationMessageResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElement;
use App\Models\InfLine;
use App\Models\InfTimetableLocationMessage;
use App\Models\InfZuglaufmeldungType;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfTimetableLocationMessageResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $model = InfTimetableLocationMessage::class;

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
        return $schema->schema(self::fields(lockLineToActiveLine: true));
    }

    /**
     * Used by the global "Fahrplan-Standortmeldungen" settings-page table.
     * inf_timetable_location_messages has no line_id column of its own (only
     * element_id) — the line is only used here to narrow the Betriebsstelle
     * dropdown, so unlike the sibling *ScopedLineField resources this filter
     * is never persisted and, unlocked, defaults to showing every line's
     * elements instead of requiring a choice first.
     */
    public static function settingsForm(Schema $schema): Schema
    {
        return $schema->schema(self::fields(lockLineToActiveLine: false));
    }

    /**
     * @return array<int, Component>
     */
    protected static function fields(bool $lockLineToActiveLine): array
    {
        $elementOptions = function (Get $get) {
            $query = InfElement::whereHas('elementType', fn ($q) => $q->where('code', 'operational_point'));

            if ($lineId = $get('line_filter')) {
                $query->where('line_id', (int) $lineId);
            }

            return $query->orderBy('line_id')->orderBy('km_from')->get()
                ->mapWithKeys(fn ($e) => [$e->id => "{$e->code} – {$e->name}"]);
        };

        $lineFilter = Forms\Components\Select::make('line_filter')
            ->label(t('railsky.infrastructure.labels.line'))
            ->helperText('Nur zur Eingrenzung der Betriebsstellen-Auswahl, wird nicht gespeichert.')
            ->options(InfLine::active()->pluck('name', 'id'))
            ->searchable()
            ->live()
            ->dehydrated(false)
            ->default(fn () => app(InfLineAccessService::class)->getActiveLine()?->id)
            ->afterStateHydrated(function (Forms\Components\Select $component, $record) {
                if ($record?->element?->line_id) {
                    $component->state($record->element->line_id);
                }
            })
            ->afterStateUpdated(fn (Set $set) => $set('element_id', null));

        if ($lockLineToActiveLine) {
            $lineFilter->disabled();
        }

        return [
            Section::make('ZLM-Vorlage pro Betriebsstelle')->schema([
                $lineFilter,
                Forms\Components\Select::make('element_id')
                    ->label('Betriebsstelle')
                    ->options($elementOptions)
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
        ];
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
            ->recordActions([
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
