<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfLine;
use App\Services\InfLineAccessService;
use App\Services\SpeedChartPdfService;
use BackedEnum;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpeedChartViewPage extends Page
{
    use HasSubscriptionAccess;

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $slug = 'speed-chart-view';

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = true;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.admin.pages.speed-chart-view-page';

    public ?InfLine $line = null;

    public array $ascendingEntries = [];

    public array $descendingEntries = [];

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.speed_chart.view_page.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.infrastructure');
    }

    public function getTitle(): string
    {
        if ($this->line) {
            return __('railsky.infrastructure.speed_chart.view_page.navigation_label').' - '.$this->line->code;
        }

        return __('railsky.infrastructure.speed_chart.view_page.navigation_label');
    }

    public function mount(): void
    {
        $lineAccessService = app(InfLineAccessService::class);
        $this->line = $lineAccessService->getActiveLine();

        if ($this->line) {
            $pdfService = app(SpeedChartPdfService::class);
            $entries = $pdfService->generateEntriesForLine($this->line);

            $this->ascendingEntries = $pdfService->processEntriesForVzg($entries, 'ascending');
            $this->descendingEntries = $pdfService->processEntriesForVzg($entries, 'descending');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('exportPdf')
                ->label(__('railsky.infrastructure.speed_chart.actions.export_pdf'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->visible(fn () => $this->line !== null)
                ->action(fn () => $this->exportPdf()),

            Actions\Action::make('print')
                ->label(__('railsky.infrastructure.speed_chart.actions.print'))
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->visible(fn () => $this->line !== null)
                ->extraAttributes(['onclick' => 'window.print()']),
        ];
    }

    public function exportPdf(): StreamedResponse
    {
        if (! $this->line) {
            Notification::make()
                ->title(__('railsky.infrastructure.speed_chart.view_page.no_line_selected'))
                ->danger()
                ->send();

            return response()->noContent();
        }

        $pdfService = app(SpeedChartPdfService::class);
        $pdf = $pdfService->generateForLine($this->line);
        $filename = $pdfService->generateFilenameForLine($this->line);

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            $filename,
            ['Content-Type' => 'application/pdf']
        );
    }
}
