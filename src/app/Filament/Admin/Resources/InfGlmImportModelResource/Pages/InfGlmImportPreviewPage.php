<?php

namespace App\Filament\Admin\Resources\InfGlmImportModelResource\Pages;

use App\Filament\Admin\Resources\InfGlmImportModelResource;
use App\Models\InfGlmImportModel;
use App\Services\InfGlmImportService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Storage;

class InfGlmImportPreviewPage extends Page
{
    protected static string $resource = InfGlmImportModelResource::class;

    protected string $view = 'filament.admin.pages.inf-glm-import-preview';

    public InfGlmImportModel $record;

    public array $previewResult = [];

    public bool $hasPreview = false;

    public function mount(InfGlmImportModel $record): void
    {
        $this->record = $record->load('sensors');
    }

    public function getTitle(): string
    {
        return __('railsky.track_geometry.actions.preview_file').': '.$this->record->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(__('railsky.actions.back'))
                ->icon('heroicon-o-arrow-left')
                ->url(InfGlmImportModelResource::getUrl('edit', ['record' => $this->record]))
                ->color('gray'),

            Actions\Action::make('upload_test_file')
                ->label(__('railsky.track_geometry.actions.upload_test_file'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('primary')
                ->form([
                    Forms\Components\FileUpload::make('test_file')
                        ->label(__('railsky.track_geometry.labels.glm_file'))
                        ->required()
                        ->disk('local')
                        ->directory('glm-preview')
                        ->acceptedFileTypes(['text/plain', 'text/csv', 'application/octet-stream', 'application/vnd.ms-excel'])
                        ->maxSize(10 * 1024),

                    Forms\Components\TextInput::make('max_rows')
                        ->label(__('railsky.track_geometry.labels.preview_max_rows'))
                        ->integer()
                        ->default(50)
                        ->minValue(5)
                        ->maxValue(500),
                ])
                ->action(function (array $data): void {
                    $path = Storage::disk('local')->path($data['test_file']);

                    try {
                        $this->previewResult = app(InfGlmImportService::class)
                            ->previewFile($this->record, $path, (int) ($data['max_rows'] ?? 50));
                        $this->hasPreview = true;
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->danger()
                            ->title(__('railsky.track_geometry.messages.import_error'))
                            ->body($e->getMessage())
                            ->send();
                    } finally {
                        Storage::disk('local')->delete($data['test_file']);
                    }
                }),
        ];
    }
}
