<?php

namespace App\Filament\Admin\Resources\InfSpeedRestrictionResource\Pages;

use App\Filament\Admin\Resources\InfSpeedRestrictionResource;
use App\Services\InfLineAccessService;
use App\Services\SpeedRestrictionPdfService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListInfSpeedRestrictions extends ListRecords
{
    protected static string $resource = InfSpeedRestrictionResource::class;

    protected function getHeaderActions(): array
    {
        $lineAccessService = app(InfLineAccessService::class);
        $activeLine = $lineAccessService->getActiveLine();

        return [
            Actions\Action::make('exportPdf')
                ->label(__('railsky.infrastructure.speed_restrictions.actions.export_pdf'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->visible(fn () => $activeLine !== null)
                ->action(function () use ($activeLine): StreamedResponse {
                    if (! $activeLine) {
                        Notification::make()
                            ->danger()
                            ->title(__('railsky.infrastructure.speed_restrictions.errors.no_line_selected'))
                            ->send();

                        return response()->noContent();
                    }

                    $pdfService = app(SpeedRestrictionPdfService::class);
                    $pdf = $pdfService->generateForLine($activeLine);
                    $filename = $pdfService->generateFilename($activeLine);

                    return response()->streamDownload(
                        fn () => print ($pdf->output()),
                        $filename,
                        [
                            'Content-Type' => 'application/pdf',
                        ]
                    );
                }),

            Actions\CreateAction::make(),
        ];
    }
}
