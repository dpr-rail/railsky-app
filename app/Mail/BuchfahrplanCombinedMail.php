<?php

namespace App\Mail;

use App\Models\InfLine;
use App\Services\InfBildfahrplanPdfService;
use App\Services\InfBuchfahrplanPdfService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable for combined day-export Buchfahrplan PDFs (one per operating day / EVU).
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class BuchfahrplanCombinedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  int[]  $trainPathIds  IDs of train paths to include
     * @param  string  $dateFilter  ISO date (Y-m-d)
     * @param  string  $customMessage  Optional free-text body
     * @param  string  $operatorName  EVU name (for per-operator mails)
     * @param  bool  $includeOverview  Prepend overview page to Buchfahrplan
     * @param  int|null  $lineId  Line ID — required when bildfahrplanMode ≠ 'none'
     * @param  string  $bildfahrplanMode  'none' | 'combined' | 'separate'
     *                                    combined → Bildfahrplan as first page of Buchfahrplan PDF
     *                                    separate → Bildfahrplan as second PDF attachment
     * @param  bool  $includeFdlTable  Insert the chronological Fahrdienstleiter page
     *                                 (see InfBuchfahrplanPdfService::buildFahrdienstleiterEvents()).
     */
    public function __construct(
        public readonly array $trainPathIds,
        public readonly string $dateFilter,
        public readonly string $customMessage = '',
        public readonly string $operatorName = '',
        public readonly bool $includeOverview = false,
        public readonly ?int $lineId = null,
        public readonly string $bildfahrplanMode = 'none',
        public readonly bool $includeFdlTable = false,
    ) {}

    public function envelope(): Envelope
    {
        $date = Carbon::parse($this->dateFilter)->format('d.m.Y');
        $subject = "Buchfahrplan Tagesexport {$date}";
        if ($this->operatorName) {
            $subject .= " – {$this->operatorName}";
        }

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $line = $this->lineId ? InfLine::find($this->lineId) : null;

        return new Content(
            view: 'emails.buchfahrplan-combined',
            with: [
                'dateFilter' => $this->dateFilter,
                'lineName' => $line?->name ?? '',
                'operatorName' => $this->operatorName,
                'trainCount' => count($this->trainPathIds),
                'customMessage' => $this->customMessage,
                'bildfahrplanMode' => $this->bildfahrplanMode,
            ]
        );
    }

    public function attachments(): array
    {
        $bfService = app(InfBuchfahrplanPdfService::class);
        $dateSlug = str_replace('-', '', $this->dateFilter);

        // For 'combined' mode: embed Bildfahrplan as first page of the Buchfahrplan PDF
        $diagramData = null;
        if ($this->bildfahrplanMode === 'combined' && $this->lineId) {
            $line = InfLine::find($this->lineId);
            if ($line) {
                $bfpService = app(InfBildfahrplanPdfService::class);
                $diagramData = array_merge(
                    $bfpService->getDiagramData($line, $this->dateFilter),
                    ['date' => $this->dateFilter]
                );
            }
        }

        $attachments = [
            Attachment::fromData(
                fn () => $bfService->generateCombinedRaw(
                    $this->trainPathIds,
                    $this->dateFilter,
                    $this->includeOverview,
                    $diagramData,
                    $this->includeFdlTable
                ),
                "Buchfahrplan_{$dateSlug}.pdf"
            )->withMime('application/pdf'),
        ];

        // For 'separate' mode: Bildfahrplan as second PDF attachment
        if ($this->bildfahrplanMode === 'separate' && $this->lineId) {
            $bfpService = app(InfBildfahrplanPdfService::class);
            $line = InfLine::findOrFail($this->lineId);

            $attachments[] = Attachment::fromData(
                fn () => $bfpService->generatePdfRaw($line, $this->dateFilter),
                "Bildfahrplan_{$dateSlug}.pdf"
            )->withMime('application/pdf');
        }

        return $attachments;
    }
}
