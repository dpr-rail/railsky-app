<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A scheduled report as an attachment. The file is already computed for the recipient
 * (with their own permissions) — this class only carries and presents it.
 */
class ScheduledReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $reportName,
        public readonly string $filename,
        public readonly string $content,
        public readonly string $mime,
        public readonly int $rows,
        public readonly ?string $datasetLabel,
        public readonly string $timing,
        public readonly string $openUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '['.config('app.name', 'Railsky').'] '.$this->reportName);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.scheduled-report');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->content, $this->filename)->withMime($this->mime)];
    }
}
