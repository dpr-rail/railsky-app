<?php

namespace App\Services;

use App\Models\ZlbCommand;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

/**
 * ZLB Command PDF Service — generates a PDF of the ZLB-Befehl for the Tf.
 * Replicates Vordruck 436.0001V04 layout.
 */
class ZlbCommandPdfService
{
    /**
     * Generate a PDF for a ZLB-Befehl and return the raw PDF content.
     * The Tf can download this directly from the public page.
     */
    public function generateForCommand(ZlbCommand $command): string
    {
        $command->load(['book.configuration', 'issuedBy', 'entry']);

        $pdf = Pdf::loadView('pdf.zlb-command', [
            'command' => $command,
            'book' => $command->book,
            'configuration' => $command->book->configuration,
            'issuedBy' => $command->issuedBy,
        ])->setPaper('A4', 'portrait');

        Log::info('ZLB Command PDF generated', [
            'command_id' => $command->id,
            'train_number' => $command->zug_oder_sperrfahrt_nummer,
        ]);

        return $pdf->output();
    }

    /**
     * Return a Laravel response suitable for download.
     */
    public function downloadResponse(ZlbCommand $command): \Illuminate\Http\Response
    {
        $content = $this->generateForCommand($command);
        $filename = "zlb-befehl_{$command->sequence_number}_{$command->zug_oder_sperrfahrt_nummer}.pdf";

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
