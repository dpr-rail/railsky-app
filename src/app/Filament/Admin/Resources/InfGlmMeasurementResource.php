<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfGlmMeasurementResource\Pages;
use App\Filament\Admin\Resources\InfGlmMeasurementResource\RelationManagers\MeasurementFilesRelationManager;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Jobs\GenerateGlmDefectsJob;
use App\Models\InfGlmImportModel;
use App\Models\InfGlmMeasurement;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * GLM Measurement Resource — Manage measurement campaigns.
 *
 * Each campaign groups one or more .dat measurement files under a single
 * date and description. Files are managed via the relation manager.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class InfGlmMeasurementResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfGlmMeasurement::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_track_geometry';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?int $navigationSort = 20;

    public static function getNavigationLabel(): string
    {
        return __('railsky.track_geometry.measurement.plural_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.track_geometry.measurement.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.track_geometry.measurement.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.infrastructure.navigation.inspection_management');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['line', 'importModel', 'files']);

        $lineAccessService = app(InfLineAccessService::class);
        $activeLine = $lineAccessService->getActiveLine();

        if ($activeLine) {
            $query->where('line_id', $activeLine->id);
        } else {
            $accessibleLineIds = $lineAccessService->getAccessibleLines()->pluck('id');
            $query->whereIn('line_id', $accessibleLineIds);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('railsky.fields.general'))
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label(__('railsky.fields.name'))
                        ->required()
                        ->maxLength(255),
                    Forms\Components\DatePicker::make('measurement_date')
                        ->label(__('railsky.track_geometry.labels.measurement_date'))
                        ->required()
                        ->default(today()),
                    Forms\Components\TextInput::make('measured_by')
                        ->label(__('railsky.track_geometry.labels.measured_by'))
                        ->nullable()
                        ->maxLength(255),
                ])->columns(3),

            Section::make(__('railsky.track_geometry.sections.line_and_model'))
                ->schema([
                    Forms\Components\Hidden::make('line_id'),
                    Forms\Components\Select::make('import_model_id')
                        ->label(__('railsky.track_geometry.import_model.label'))
                        ->helperText(__('railsky.track_geometry.help.import_model_for_campaign'))
                        ->options(InfGlmImportModel::active()->orderBy('name')->pluck('name', 'id'))
                        ->required()
                        ->searchable(),
                ])->columns(1),

            Section::make(__('railsky.fields.notes'))
                ->schema([
                    Forms\Components\Textarea::make('notes')
                        ->label(__('railsky.fields.notes'))
                        ->rows(3)
                        ->columnSpanFull(),
                ])->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.fields.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('measurement_date')
                    ->label(__('railsky.track_geometry.labels.measurement_date'))
                    ->date('d.m.Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('importModel.name')
                    ->label(__('railsky.track_geometry.import_model.label'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('files_count')
                    ->label(__('railsky.track_geometry.measurement_file.plural_label'))
                    ->counts('files')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('km_range')
                    ->label('km')
                    ->getStateUsing(fn ($record) => $record->km_range)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('railsky.fields.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'gray',
                        'importing' => 'warning',
                        'completed' => 'success',
                        'error' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => __("railsky.track_geometry.measurement.status.{$state}")),
                Tables\Columns\TextColumn::make('defects_count')
                    ->label(__('railsky.inspection.resources.defect.plural_label'))
                    ->counts('defects')
                    ->badge()
                    ->color('danger'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.fields.created_at'))
                    ->dateTime('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('railsky.fields.status'))
                    ->options([
                        'pending' => __('railsky.track_geometry.measurement.status.pending'),
                        'importing' => __('railsky.track_geometry.measurement.status.importing'),
                        'completed' => __('railsky.track_geometry.measurement.status.completed'),
                        'error' => __('railsky.track_geometry.measurement.status.error'),
                    ]),
            ])
            ->actions([
                Actions\Action::make('visualization')
                    ->label(__('railsky.track_geometry.actions.visualization'))
                    ->icon('heroicon-o-presentation-chart-line')
                    ->color('info')
                    ->visible(fn ($record) => $record->status === InfGlmMeasurement::STATUS_COMPLETED)
                    ->url(fn ($record) => InfGlmMeasurementResource::getUrl('visualization', ['record' => $record])),

                Actions\Action::make('generate_defects')
                    ->label(__('railsky.track_geometry.actions.generate_defects'))
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->visible(fn ($record) => $record->status === InfGlmMeasurement::STATUS_COMPLETED)
                    ->requiresConfirmation()
                    ->modalHeading(__('railsky.track_geometry.actions.generate_defects'))
                    ->modalDescription(__('railsky.track_geometry.messages.generate_defects_confirm'))
                    ->action(function (InfGlmMeasurement $record) {
                        GenerateGlmDefectsJob::dispatch($record);

                        Notification::make()
                            ->success()
                            ->title(__('railsky.track_geometry.messages.defects_queued'))
                            ->send();
                    }),

                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('measurement_date', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            MeasurementFilesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfGlmMeasurements::route('/'),
            'create' => Pages\CreateInfGlmMeasurement::route('/create'),
            'edit' => Pages\EditInfGlmMeasurement::route('/{record}/edit'),
            'visualization' => Pages\InfGlmVisualizationPage::route('/{record}/visualization'),
        ];
    }
}
