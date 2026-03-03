<?php

namespace App\Filament\Admin\Resources\InfGlmMeasurementResource\Pages;

use App\Filament\Admin\Resources\InfGlmMeasurementResource;
use App\Models\InfGlmImportModel;
use App\Models\InfGlmMeasurement;
use App\Models\InfGlmMeasurementFile;
use App\Services\InfGlmImportService;
use App\Services\InfLineAccessService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Illuminate\Support\Facades\Storage;

class ListInfGlmMeasurements extends ListRecords
{
    protected static string $resource = InfGlmMeasurementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),

            Actions\Action::make('bulk_import_directory')
                ->label(__('railsky.track_geometry.actions.bulk_import_directory'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('warning')
                ->modalWidth('xl')
                ->form([
                    Forms\Components\TextInput::make('campaign_name')
                        ->label(__('railsky.track_geometry.labels.campaign_name'))
                        ->helperText(__('railsky.track_geometry.help.campaign_name'))
                        ->nullable()
                        ->maxLength(255),

                    Forms\Components\FileUpload::make('glm_files')
                        ->label(__('railsky.track_geometry.labels.glm_files'))
                        ->multiple()
                        ->required()
                        ->disk('local')
                        ->directory('glm-uploads')
                        ->maxSize(50 * 1024),

                    Forms\Components\Select::make('import_model_id')
                        ->label(__('railsky.track_geometry.import_model.label'))
                        ->options(InfGlmImportModel::orderBy('name')->pluck('name', 'id'))
                        ->required()
                        ->searchable(),

                    Grid::make(2)->schema([
                        Forms\Components\DatePicker::make('measurement_date')
                            ->label(__('railsky.track_geometry.labels.measurement_date'))
                            ->default(now()->toDateString())
                            ->required(),

                        Forms\Components\TextInput::make('measured_by')
                            ->label(__('railsky.track_geometry.labels.measured_by'))
                            ->maxLength(255),
                    ]),

                    Forms\Components\Toggle::make('skip_existing')
                        ->label(__('railsky.track_geometry.labels.skip_existing'))
                        ->default(true),
                ])
                ->action(function (array $data): void {
                    $activeLine = app(InfLineAccessService::class)->getActiveLine();

                    if (! $activeLine) {
                        Notification::make()
                            ->danger()
                            ->title(__('railsky.track_geometry.messages.bulk_import_error'))
                            ->body(__('railsky.infrastructure.speed_chart.messages.select_line_first'))
                            ->send();

                        return;
                    }

                    $files = is_array($data['glm_files']) ? $data['glm_files'] : [$data['glm_files']];

                    // Auto-generate a campaign name if none provided
                    $campaignName = ! empty($data['campaign_name'])
                        ? $data['campaign_name']
                        : ($data['measurement_date'] ?? now()->toDateString()).' ('.count($files).' '.
                          __('railsky.track_geometry.measurement_file.plural_label').')';

                    // Create one campaign for all uploaded files
                    $measurement = InfGlmMeasurement::create([
                        'line_id' => $activeLine->id,
                        'import_model_id' => $data['import_model_id'],
                        'name' => $campaignName,
                        'measurement_date' => $data['measurement_date'] ?? now()->toDateString(),
                        'measured_by' => $data['measured_by'] ?? null,
                        'status' => InfGlmMeasurement::STATUS_PENDING,
                        'imported_by_id' => auth()->id(),
                    ]);

                    $service = app(InfGlmImportService::class);
                    $imported = 0;
                    $skipped = 0;
                    $errors = [];

                    foreach ($files as $sortOrder => $storedPath) {
                        $fileName = basename($storedPath);
                        $absolutePath = Storage::disk('local')->path($storedPath);

                        if (! empty($data['skip_existing'])) {
                            $exists = InfGlmMeasurementFile::whereHas('measurement', fn ($q) => $q->where('import_model_id', $data['import_model_id']))
                                ->where('file_name', $fileName)
                                ->exists();
                            if ($exists) {
                                $skipped++;

                                continue;
                            }
                        }

                        $file = InfGlmMeasurementFile::create([
                            'measurement_id' => $measurement->id,
                            'file_name' => $fileName,
                            'sort_order' => $sortOrder,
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

                    $body = __('railsky.track_geometry.messages.bulk_import_done', [
                        'imported' => $imported,
                        'skipped' => $skipped,
                        'total' => count($files),
                    ]);

                    if (! empty($errors)) {
                        $body .= "\n".implode("\n", array_slice($errors, 0, 5));
                    }

                    Notification::make()
                        ->success()
                        ->title(__('railsky.track_geometry.actions.bulk_import_directory'))
                        ->body($body)
                        ->send();
                }),
        ];
    }
}
