<?php

namespace App\Mail;

use App\Models\InfTrainPath;
use App\Services\InfBuchfahrplanPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable to send a Buchfahrplan PDF to the railway operator contact.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class BuchfahrplanMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly InfTrainPath $trainPath,
        public readonly string $message = ''
    ) {}

    public function envelope(): Envelope
    {
        $trainNumber = $this->trainPath->train_number;
        $line = $this->trainPath->line?->name ?? '';

        return new Envelope(
            subject: "Buchfahrplan Zug {$trainNumber}".($line ? " · {$line}" : ''),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.buchfahrplan',
            with: [
                'trainPath' => $this->trainPath,
                'customMessage' => $this->message,
            ]
        );
    }

    public function attachments(): array
    {
        $service = app(InfBuchfahrplanPdfService::class);
        $pdfContent = $service->generateRaw($this->trainPath);
        $filename = "Buchfahrplan_{$this->trainPath->train_number}.pdf";

        return [
            Attachment::fromData(fn () => $pdfContent, $filename)
                ->withMime('application/pdf'),
        ];
    }
}
