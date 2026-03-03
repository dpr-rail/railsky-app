<?php

namespace App\Services;

use App\Models\ZlbBook;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * ZLB PDF Service — generates a PDF of the Zugmeldebuch upon book closure.
 * PDF is saved to storage and the path is recorded on the ZlbBook model.
 */
class ZlbPdfService
{
    /**
     * Generate a PDF for the given ZlbBook.
     * Returns the storage path on success, null on failure.
     */
    public function generateForBook(ZlbBook $book): ?string
    {
        try {
            $book->load([
                'configuration.stationConfigs.infElement',
                'entries.messages',
                'entries.ril408Entries',
                'entries.remarks',
                'sectionLocks',
                'zugleiter',
            ]);

            $pdf = Pdf::loadView('pdf.zlb-book', [
                'book' => $book,
                'configuration' => $book->configuration,
                'stations' => $book->configuration->stationConfigs,
                'entries' => $book->entries,
            ])->setPaper('A3', 'landscape');

            $directory = "zlb/{$book->tenant_id}/{$book->date->format('Y/m')}";
            $filename = "zugmeldebuch_{$book->date->format('Y-m-d')}_buch{$book->id}.pdf";
            $path = "{$directory}/{$filename}";

            Storage::put($path, $pdf->output());

            $book->update(['pdf_path' => $path]);

            Log::info('ZLB PDF generated', [
                'book_id' => $book->id,
                'tenant_id' => $book->tenant_id,
                'path' => $path,
            ]);

            return $path;
        } catch (\Throwable $e) {
            Log::error('ZLB PDF generation failed', [
                'book_id' => $book->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Get a download URL for the book's PDF.
     */
    public function getDownloadUrl(ZlbBook $book): ?string
    {
        if (! $book->pdf_path) {
            return null;
        }

        return Storage::url($book->pdf_path);
    }
}
