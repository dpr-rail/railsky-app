<?php

namespace App\Services;

use App\Models\AuthorityReport;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class AuthorityEmailService
{
    /**
     * Send authority report via email
     */
    public function sendReport(AuthorityReport $report): void
    {
        $email = Mail::to($report->email_to)
            ->from($report->email_from);

        // Set email subject with threading reference
        $subject = $this->buildSubject($report);

        // Build email content
        if ($report->is_formal) {
            // Formal PDF-based report
            $this->sendFormalReport($email, $report, $subject);
        } else {
            // Informal correspondence
            $this->sendInformalCorrespondence($email, $report, $subject);
        }
    }

    /**
     * Send formal PDF-based report
     */
    private function sendFormalReport($email, AuthorityReport $report, string $subject): void
    {
        $email->send(function (Message $message) use ($report, $subject) {
            $message->subject($subject);

            // Set Message-ID for threading
            $message->getHeaders()->addTextHeader('Message-ID', "<{$report->thread_id}@railsky.app>");

            // If this is a reply, set In-Reply-To
            if ($report->parent_id) {
                $parent = $report->parent;
                $message->getHeaders()->addTextHeader('In-Reply-To', "<{$parent->thread_id}@railsky.app>");
                $message->getHeaders()->addTextHeader('References', "<{$parent->thread_id}@railsky.app>");
            }

            // Email body
            $body = $this->buildFormalEmailBody($report);
            $message->html($body);

            // Attach PDF
            if ($report->pdf_path) {
                $pdfPath = storage_path('app/'.$report->pdf_path);
                if (file_exists($pdfPath)) {
                    $message->attach($pdfPath, [
                        'as' => basename($report->pdf_path),
                        'mime' => 'application/pdf',
                    ]);
                }
            }
        });
    }

    /**
     * Send informal correspondence
     */
    private function sendInformalCorrespondence($email, AuthorityReport $report, string $subject): void
    {
        $email->send(function (Message $message) use ($report, $subject) {
            $message->subject($subject);

            // Set Message-ID for threading
            $message->getHeaders()->addTextHeader('Message-ID', "<{$report->thread_id}@railsky.app>");

            // If this is a reply, set In-Reply-To
            if ($report->parent_id) {
                $parent = $report->parent;
                $message->getHeaders()->addTextHeader('In-Reply-To', "<{$parent->thread_id}@railsky.app>");
                $message->getHeaders()->addTextHeader('References', "<{$parent->thread_id}@railsky.app>");
            }

            // Email body with timeline if present
            $body = $this->buildInformalEmailBody($report);
            $message->html($body);

            // Attach files if present
            if ($report->attachments) {
                foreach ($report->attachments as $attachment) {
                    $filePath = storage_path('app/'.$attachment['path']);
                    if (file_exists($filePath)) {
                        $message->attach($filePath, [
                            'as' => $attachment['filename'],
                            'mime' => $attachment['mime_type'] ?? 'application/octet-stream',
                        ]);
                    }
                }
            }
        });
    }

    /**
     * Build email subject with threading reference
     */
    private function buildSubject(AuthorityReport $report): string
    {
        $baseSubject = $report->subject;

        // Add reference ID to subject for easy manual threading
        return "{$baseSubject} - [Ref: {$report->thread_id}]";
    }

    /**
     * Build email body for formal reports
     */
    private function buildFormalEmailBody(AuthorityReport $report): string
    {
        $employee = $report->employee;
        $typeName = $report->report_type_name;

        $html = <<<HTML
        <html>
        <body style="font-family: Arial, sans-serif; font-size: 12pt; line-height: 1.6; color: #333;">
            <h2 style="color: #004085; border-bottom: 2px solid #004085; padding-bottom: 10px;">
                {$typeName}
            </h2>

            <p>Sehr geehrte Damen und Herren,</p>

            <p>anbei erhalten Sie die Meldung gemäß TfV für:</p>

            <div style="background-color: #f8f9fa; border-left: 4px solid #004085; padding: 15px; margin: 20px 0;">
                <strong>Mitarbeiter:</strong> {$employee->full_name}<br>
                <strong>Geburtsdatum:</strong> {$employee->birth_date->format('d.m.Y')}<br>
        HTML;

        if ($report->additionalCertificate) {
            $html .= "<strong>Zusatzbescheinigung Nr.:</strong> {$report->additionalCertificate->certificate_number}<br>";
        }

        $html .= <<<'HTML'
            </div>

            <p>Die vollständigen Unterlagen entnehmen Sie bitte dem beigefügten PDF-Dokument.</p>
        HTML;

        if ($report->notes) {
            $html .= <<<HTML
            <div style="background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0;">
                <strong>Anmerkungen:</strong><br>
                {$report->notes}
            </div>
            HTML;
        }

        $html .= <<<HTML
            <p style="margin-top: 30px;">Mit freundlichen Grüßen</p>

            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6; font-size: 10pt; color: #6c757d;">
                <p>
                    <strong>Systemreferenz:</strong> {$report->thread_id}<br>
                    <strong>Erstellt am:</strong> {$report->created_at->format('d.m.Y H:i')} Uhr<br>
                    Bei Rückfragen geben Sie bitte die Systemreferenz an.
                </p>
            </div>
        </body>
        </html>
        HTML;

        return $html;
    }

    /**
     * Build email body for informal correspondence
     */
    private function buildInformalEmailBody(AuthorityReport $report): string
    {
        $employee = $report->employee;

        $html = <<<HTML
        <html>
        <body style="font-family: Arial, sans-serif; font-size: 12pt; line-height: 1.6; color: #333;">
            <h2 style="color: #004085; border-bottom: 2px solid #004085; padding-bottom: 10px;">
                {$report->subject}
            </h2>

            <p>Sehr geehrte Damen und Herren,</p>

            <div style="margin: 20px 0;">
                {$report->body}
            </div>

            <div style="background-color: #f8f9fa; border-left: 4px solid #004085; padding: 15px; margin: 20px 0;">
                <strong>Betroffener Mitarbeiter:</strong> {$employee->full_name}<br>
                <strong>Geburtsdatum:</strong> {$employee->birth_date->format('d.m.Y')}
        HTML;

        if ($report->additionalCertificate) {
            $html .= "<br><strong>Zusatzbescheinigung Nr.:</strong> {$report->additionalCertificate->certificate_number}";
        }

        $html .= '</div>';

        // Add timeline if present
        if ($report->timeline_data && count($report->timeline_data) > 0) {
            $html .= $this->buildTimelineHtml($report->timeline_data);
        }

        $html .= <<<HTML
            <p style="margin-top: 30px;">Mit freundlichen Grüßen</p>

            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6; font-size: 10pt; color: #6c757d;">
                <p>
                    <strong>Systemreferenz:</strong> {$report->thread_id}<br>
                    <strong>Erstellt am:</strong> {$report->created_at->format('d.m.Y H:i')} Uhr<br>
                    Bei Rückfragen geben Sie bitte die Systemreferenz an und behalten Sie diese im Betreff bei.
                </p>
            </div>
        </body>
        </html>
        HTML;

        return $html;
    }

    /**
     * Build timeline HTML from timeline data
     */
    private function buildTimelineHtml(array $timelineData): string
    {
        $html = <<<'HTML'
        <div style="margin: 30px 0;">
            <h3 style="color: #004085; border-bottom: 1px solid #004085; padding-bottom: 5px;">
                Chronologie der Ereignisse
            </h3>
            <div style="border-left: 3px solid #004085; padding-left: 20px; margin-left: 10px;">
        HTML;

        foreach ($timelineData as $event) {
            $date = isset($event['date']) ? \Carbon\Carbon::parse($event['date'])->format('d.m.Y') : '';
            $title = $event['title'] ?? '';
            $description = $event['description'] ?? '';
            $type = $event['type'] ?? '';

            // Choose icon/color based on event type
            $color = match ($type) {
                'monitoring' => '#28a745',
                'suspension' => '#dc3545',
                'security_event' => '#ffc107',
                default => '#6c757d',
            };

            $html .= <<<HTML
            <div style="margin-bottom: 20px; position: relative;">
                <div style="position: absolute; left: -30px; top: 0; width: 15px; height: 15px; background-color: {$color}; border-radius: 50%;"></div>
                <div style="background-color: #f8f9fa; padding: 10px; border-radius: 5px;">
                    <strong style="color: {$color};">{$date}</strong> - {$title}<br>
                    <span style="font-size: 10pt; color: #6c757d;">{$description}</span>
                </div>
            </div>
            HTML;
        }

        $html .= <<<'HTML'
            </div>
        </div>
        HTML;

        return $html;
    }
}
