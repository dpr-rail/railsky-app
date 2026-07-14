<?php

namespace App\Filament\Admin\Resources\InfGlmMeasurementResource\RelationManagers;

use App\Filament\Admin\Resources\InfGlmMeasurementResource;
use App\Jobs\GenerateGlmDefectsJob;
use App\Models\InfGlmImportModel;
use App\Models\InfGlmMeasurement;
use App\Models\InfGlmMeasurementFile;
use App\Services\InfGlmImportService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

/**
 * Relation Manager: measurement files (Messdateien) within a measurement campaign.
 *
 * Allows uploading, correcting and visualising individual .dat files.
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class MeasurementFilesRelationManager extends RelationManager
{
    protected static string $relationship = 'files';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('railsky.track_geometry.measurement_file.plural_label');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\TextInput::make('file_name')
                ->label(__('railsky.track_geometry.labels.file_name'))
                ->maxLength(500)
                ->nullable(),
            Forms\Components\Select::make('import_model_id')
                ->label(__('railsky.track_geometry.labels.import_model_override'))
                ->helperText(t('railsky.track_geometry.help.import_model_override'))
                ->options(InfGlmImportModel::active()->orderBy('name')->pluck('name', 'id'))
                ->nullable()
                ->searchable(),
            Forms\Components\TextInput::make('sort_order')
                ->label(__('railsky.fields.sort_order'))
                ->integer()
                ->default(0),
            Forms\Components\Textarea::make('notes')
                ->label(__('railsky.fields.notes'))
                ->rows(2)
                ->nullable(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('file_name')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable()
                    ->width(50),
                Tables\Columns\TextColumn::make('file_name')
                    ->label(__('railsky.track_geometry.labels.file_name'))
                    ->searchable()
                    ->limit(40),
                Tables\Columns\TextColumn::make('km_range')
                    ->label('km')
                    ->getStateUsing(fn ($record) => $record->km_range)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('row_count')
                    ->label(__('railsky.track_geometry.labels.row_count'))
                    ->numeric()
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
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.fields.created_at'))
                    ->dateTime('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Actions\Action::make('upload_file')
                    ->label(__('railsky.track_geometry.actions.upload_file'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->modalWidth('lg')
                    ->form([
                        Forms\Components\FileUpload::make('glm_files')
                            ->label(__('railsky.track_geometry.labels.glm_files'))
                            ->multiple()
                            ->required()
                            ->disk('local')
                            ->directory('glm-uploads')
                            ->maxSize(50 * 1024),
                        Forms\Components\Select::make('import_model_id')
                            ->label(__('railsky.track_geometry.labels.import_model_override'))
                            ->helperText(t('railsky.track_geometry.help.import_model_override'))
                            ->options(InfGlmImportModel::active()->orderBy('name')->pluck('name', 'id'))
                            ->nullable()
                            ->searchable(),
                    ])
                    ->action(function (array $data): void {
                        /** @var InfGlmMeasurement $measurement */
                        $measurement = $this->getOwnerRecord();
                        $service = app(InfGlmImportService::class);

                        $files = is_array($data['glm_files']) ? $data['glm_files'] : [$data['glm_files']];
                        $imported = 0;
                        $errors = [];

                        foreach ($files as $storedPath) {
                            $fileName = basename($storedPath);
                            $absolutePath = Storage::disk('local')->path($storedPath);

                            $nextSort = InfGlmMeasurementFile::where('measurement_id', $measurement->id)
                                ->max('sort_order') ?? -1;

                            $file = InfGlmMeasurementFile::create([
                                'measurement_id' => $measurement->id,
                                'import_model_id' => $data['import_model_id'] ?? null,
                                'file_name' => $fileName,
                                'sort_order' => $nextSort + 1,
                                'status' => InfGlmMeasurementFile::STATUS_PENDING,
                                'imported_by_id' => auth()->id(),
                            ]);

                            try {
                                $service->import($file, $absolutePath);
                                $imported++;
                            } catch (\Throwable $e) {
                                $errors[] = "{$fileName}: ".$e->getMessage();
                            }
                        }

                        if (! empty($errors)) {
                            Notification::make()
                                ->danger()
                                ->title(__('railsky.track_geometry.messages.import_error'))
                                ->body(implode("\n", array_slice($errors, 0, 5)))
                                ->send();
                        } else {
                            Notification::make()
                                ->success()
                                ->title(__('railsky.track_geometry.messages.files_imported', ['count' => $imported]))
                                ->send();
                        }
                    }),
            ])
            ->recordActions([
                Actions\Action::make('correct_stationierung')
                    ->label(__('railsky.track_geometry.actions.correct_stationierung'))
                    ->icon('heroicon-o-wrench')
                    ->color('warning')
                    ->visible(fn ($record) => $record->status === InfGlmMeasurementFile::STATUS_COMPLETED)
                    ->form([
                        Forms\Components\TextInput::make('from_row')
                            ->label(__('railsky.track_geometry.labels.correction_from_row'))
                            ->integer()
                            ->required()
                            ->minValue(1),
                        Forms\Components\Select::make('direction')
                            ->label(__('railsky.track_geometry.labels.correction_direction'))
                            ->options([
                                'forward' => __('railsky.track_geometry.options.direction.forward'),
                                'backward' => __('railsky.track_geometry.options.direction.backward'),
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('new_km_value')
                            ->label(__('railsky.track_geometry.labels.new_km_value'))
                            ->numeric()
                            ->step(0.001)
                            ->required()
                            ->suffix('km'),
                    ])
                    ->action(function (array $data, InfGlmMeasurementFile $record): void {
                        $fromRowKm = $record->rows()
                            ->where('row_number', $data['from_row'])
                            ->value('distance_raw');

                        $offset = $fromRowKm !== null
                            ? (float) $data['new_km_value'] - (float) $fromRowKm
                            : 0.0;

                        $record->update([
                            'km_correction_from_row' => $data['from_row'],
                            'km_correction_direction' => $data['direction'],
                            'km_correction_offset' => round($offset, 3),
                        ]);

                        $record->rows()->chunkById(1000, function ($rows) use ($data, $offset) {
                            foreach ($rows as $row) {
                                if ($row->row_number >= $data['from_row'] && $row->distance_raw !== null) {
                                    $corrected = $data['direction'] === 'backward'
                                        ? (float) $row->distance_raw - $offset
                                        : (float) $row->distance_raw + $offset;

                                    $row->update(['distance' => round($corrected, 3)]);
                                }
                            }
                        });

                        Notification::make()
                            ->success()
                            ->title(__('railsky.track_geometry.messages.correction_applied'))
                            ->send();
                    }),

                Actions\Action::make('generate_defects')
                    ->label(__('railsky.track_geometry.actions.generate_defects'))
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->visible(fn ($record) => $record->status === InfGlmMeasurementFile::STATUS_COMPLETED)
                    ->requiresConfirmation()
                    ->modalHeading(t('railsky.track_geometry.actions.generate_defects'))
                    ->modalDescription(t('railsky.track_geometry.messages.generate_defects_confirm'))
                    ->action(function (InfGlmMeasurementFile $record): void {
                        GenerateGlmDefectsJob::dispatch($record->measurement);

                        Notification::make()
                            ->success()
                            ->title(__('railsky.track_geometry.messages.defects_queued'))
                            ->send();
                    }),

                Actions\Action::make('visualization')
                    ->label(__('railsky.track_geometry.actions.visualization'))
                    ->icon('heroicon-o-presentation-chart-line')
                    ->color('info')
                    ->visible(fn ($record) => $record->status === InfGlmMeasurementFile::STATUS_COMPLETED)
                    ->url(fn (InfGlmMeasurementFile $record) => InfGlmMeasurementResource::getUrl('visualization', [
                        'record' => $record->measurement_id,
                    ]).'?file_id='.$record->id),

                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ]);
    }
}
