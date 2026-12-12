<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfTimetablePriceResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Filament\Concerns\HasScopedLineField;
use App\Models\InfTimetablePrice;
use App\Models\InfTrainPath;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfTimetablePriceResource extends Resource
{
    use HasModuleAccess;
    use HasScopedLineField;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $model = InfTimetablePrice::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-currency-euro';

    protected static ?int $navigationSort = 54;

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.resources.timetable_price.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.resources.timetable_price.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.resources.timetable_price.plural_label');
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
     * Used by the global "Fahrplan-Trassenpreise" settings-page table, which
     * manages prices across all lines at once and therefore needs an unlocked
     * line_id field instead of the active-line lock used on this resource's
     * own pages.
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
        return [
            Section::make(__('railsky.infrastructure.timetable_price.sections.configuration'))->schema([
                Grid::make(2)->schema([
                    self::lineIdField($lockLineToActiveLine),
                    Forms\Components\Select::make('train_type')
                        ->label(t('railsky.infrastructure.timetable_price.labels.train_type_optional'))
                        ->options(InfTrainPath::getTrainTypeOptions())
                        ->nullable()
                        ->placeholder(__('railsky.infrastructure.timetable_price.labels.all_train_types')),
                ]),
                Grid::make(3)->schema([
                    Forms\Components\TextInput::make('price_per_km')
                        ->label(t('railsky.infrastructure.timetable_price.labels.price_per_km'))
                        ->required()
                        ->numeric()
                        ->step(0.0001)
                        ->prefix('€'),
                    Forms\Components\DatePicker::make('valid_from')
                        ->label(t('railsky.infrastructure.timetable_price.labels.valid_from'))
                        ->required(),
                    Forms\Components\DatePicker::make('valid_to')
                        ->label(t('railsky.infrastructure.timetable_price.labels.valid_to')),
                ]),
            ]),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where(
                'line_id', app(InfLineAccessService::class)->getActiveLine()?->id
            ))
            ->columns([
                Tables\Columns\TextColumn::make('train_type')->label(t('railsky.infrastructure.labels.train_type'))->placeholder(__('railsky.infrastructure.timetable_price.labels.all_short')),
                Tables\Columns\TextColumn::make('price_per_km')->label(t('railsky.infrastructure.timetable_price.labels.price_per_km_short'))->money('EUR', 4),
                Tables\Columns\TextColumn::make('valid_from')->label(t('railsky.infrastructure.timetable_price.labels.from_short'))->date(),
                Tables\Columns\TextColumn::make('valid_to')->label(t('railsky.infrastructure.timetable_price.labels.to_short'))->date()->placeholder('–'),
            ])
            ->defaultSort('line_id')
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
            'index' => Pages\ListInfTimetablePrices::route('/'),
            'create' => Pages\CreateInfTimetablePrice::route('/create'),
            'edit' => Pages\EditInfTimetablePrice::route('/{record}/edit'),
        ];
    }
}
