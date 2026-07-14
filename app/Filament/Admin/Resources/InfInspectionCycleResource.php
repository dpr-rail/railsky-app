<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfInspectionCycleResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElementType;
use App\Models\InfInspectionCycle;
use App\Models\InfLine;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfInspectionCycleResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_inspection_management';

    protected static ?string $model = InfInspectionCycle::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static ?int $navigationSort = 10;

    public static function getNavigationLabel(): string
    {
        return __('railsky.inspection.resources.cycle.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.inspection.resources.cycle.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.inspection.resources.cycle.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.infrastructure.navigation.inspection_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.inspection.sections.cycle_details'))
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->maxLength(100)
                            ->alphaDash(),
                        Forms\Components\TextInput::make('name')
                            ->label(__('railsky.fields.name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label('Name (Deutsch)')
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.fields.description'))
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('description_de')
                            ->label('Beschreibung (Deutsch)')
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('element_type_id')
                            ->label(__('railsky.infrastructure.labels.element_type'))
                            ->options(
                                InfElementType::active()
                                    ->orderBy('name_de')
                                    ->get()
                                    ->mapWithKeys(fn ($type) => [$type->id => $type->full_path])
                            )
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('line_id')
                            ->label(__('railsky.infrastructure.labels.line'))
                            ->options(
                                InfLine::active()
                                    ->orderBy('code')
                                    ->get()
                                    ->mapWithKeys(fn ($line) => [$line->id => $line->display_name])
                            )
                            ->nullable()
                            ->searchable()
                            ->helperText(t('railsky.infrastructure.help.cycle_line_optional')),
                        Forms\Components\TextInput::make('cycle_duration_months')
                            ->label(__('railsky.inspection.labels.cycle_duration_months'))
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->default(12)
                            ->helperText(t('railsky.inspection.help.cycle_duration_months')),
                        Forms\Components\TextInput::make('warning_days_before')
                            ->label(__('railsky.inspection.labels.warning_days_before'))
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(30),
                        Forms\Components\Toggle::make('is_active')
                            ->label(__('railsky.inspection.labels.is_active'))
                            ->default(true),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('display_name')
                    ->label(__('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),
                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('elementType.name')
                    ->label(__('railsky.infrastructure.labels.element_type'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('line.display_name')
                    ->label(__('railsky.infrastructure.labels.line'))
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('cycle_duration_months')
                    ->label(__('railsky.inspection.labels.cycle_duration_months'))
                    ->suffix(' Mon.')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.inspection.labels.is_active'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('events_count')
                    ->label(__('railsky.inspection.resources.event.plural_label'))
                    ->counts('events'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('is_active')
                    ->label(__('railsky.fields.status'))
                    ->options([
                        '1' => __('railsky.options.status.active'),
                        '0' => __('railsky.options.status.inactive'),
                    ]),
                Tables\Filters\SelectFilter::make('element_type_id')
                    ->label(__('railsky.infrastructure.labels.element_type'))
                    ->options(
                        InfElementType::active()->orderBy('name_de')->pluck('name_de', 'id')
                    ),
            ])
            ->recordActions([
                Actions\Action::make('manage_events')
                    ->label(__('railsky.inspection.resources.event.plural_label'))
                    ->icon('heroicon-o-clipboard-document-list')
                    ->url(fn ($record) => static::getUrl('events', ['record' => $record->id])),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfInspectionCycles::route('/'),
            'create' => Pages\CreateInfInspectionCycle::route('/create'),
            'edit' => Pages\EditInfInspectionCycle::route('/{record}/edit'),
            'events' => Pages\ManageInspectionEvents::route('/{record}/events'),
            'timeline' => Pages\InspectionCycleTimeline::route('/{record}/timeline'),
        ];
    }
}
