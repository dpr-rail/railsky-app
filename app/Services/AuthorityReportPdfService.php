<?php

namespace App\Services;

use App\Models\AuthorityReport;
use App\Models\User;
use Carbon\Carbon;
use TCPDF;

class AuthorityReportPdfService
{
    /**
     * Generate PDF for authority report
     */
    public function generatePdf(AuthorityReport $report, User $user): string
    {
        $html = match ($report->report_type) {
            AuthorityReport::TYPE_EMPLOYMENT_START => $this->generateEmploymentStartHtml($report),
            AuthorityReport::TYPE_EMPLOYMENT_END => $this->generateEmploymentEndHtml($report),
            AuthorityReport::TYPE_COMPETENCE_CHECK => $this->generateCompetenceCheckHtml($report),
            default => throw new \Exception('PDF generation not supported for report type: ' . $report->report_type),
        };

        // Create TCPDF instance
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

        // Set document information
        $pdf->SetCreator('RailSky System');
        $pdf->SetAuthor($user->name);
        $pdf->SetTitle($report->subject);

        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // Set margins
        $pdf->SetMargins(20, 20, 20);
        $pdf->SetAutoPageBreak(true, 20);

        // Add page
        $pdf->AddPage();

        // Set font
        $pdf->SetFont('helvetica', '', 10);

        // Write HTML content
        $pdf->writeHTML($html, true, false, true, false, '');

        // Add signature if user has one
        if ($user->hasSignature()) {
            $this->embedSignature($pdf, $user);
        }

        // Generate filename and path
        $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
        $reportTypeSlug = str_replace('_', '-', $report->report_type);
        $filename = "{$reportTypeSlug}_{$report->employee->employee_number}_{$timestamp}.pdf";
        $directory = storage_path("app/authority-reports/{$report->tenant_id}");

        // Ensure directory exists
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $outputPath = "{$directory}/{$filename}";

        // Output PDF to file
        $pdf->Output($outputPath, 'F');

        return "authority-reports/{$report->tenant_id}/{$filename}";
    }

    /**
     * Generate HTML for employment start report
     */
    private function generateEmploymentStartHtml(AuthorityReport $report): string
    {
        $employee = $report->employee;
        $certificate = $report->additionalCertificate;
        $function = $report->functionAssignment;

        return <<<HTML
        <style>
            h1 { font-size: 16pt; text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
            h2 { font-size: 12pt; margin-top: 15px; margin-bottom: 10px; border-bottom: 1px solid #666; }
            .field { margin: 8px 0; }
            .field-label { font-weight: bold; display: inline-block; width: 200px; }
            .field-value { display: inline-block; }
            .info-box { border: 1px solid #666; padding: 10px; margin: 15px 0; background-color: #f9f9f9; }
            .footer { margin-top: 30px; padding-top: 15px; border-top: 1px solid #666; font-size: 9pt; }
        </style>

        <h1>Meldung der Aufnahme einer Beschäftigung</h1>
        <p style="text-align: center; font-size: 9pt; color: #666;">gemäß § 5 Abs. 1 TfV</p>

        <h2>Persönliche Daten</h2>
        <div class="field">
            <span class="field-label">Name, Vorname:</span>
            <span class="field-value">{$employee->last_name}, {$employee->first_name}</span>
        </div>
        <div class="field">
            <span class="field-label">Geburtsdatum:</span>
            <span class="field-value">{$employee->birth_date->format('d.m.Y')}</span>
        </div>
        <div class="field">
            <span class="field-label">Geburtsort:</span>
            <span class="field-value">{$employee->birth_place}</span>
        </div>
        <div class="field">
            <span class="field-label">Staatsangehörigkeit:</span>
            <span class="field-value">{$employee->nationality}</span>
        </div>

        <h2>Triebfahrzeugführerschein</h2>
        <div class="field">
            <span class="field-label">Zusatzbescheinigung Nr.:</span>
            <span class="field-value">{$certificate->certificate_number}</span>
        </div>
        <div class="field">
            <span class="field-label">Ausgestellt am:</span>
            <span class="field-value">{$certificate->issue_date->format('d.m.Y')}</span>
        </div>
        <div class="field">
            <span class="field-label">Gültig bis:</span>
            <span class="field-value">{$certificate->expiry_date?->format('d.m.Y') ?? 'unbegrenzt'}</span>
        </div>
        <div class="field">
            <span class="field-label">Ausstellende Behörde:</span>
            <span class="field-value">{$certificate->issuing_authority}</span>
        </div>

        <h2>Beschäftigung</h2>
        <div class="field">
            <span class="field-label">Funktion:</span>
            <span class="field-value">{$function->employeeFunction->name}</span>
        </div>
        <div class="field">
            <span class="field-label">Beginn der Beschäftigung:</span>
            <span class="field-value">{$function->assigned_at->format('d.m.Y')}</span>
        </div>

        <div class="info-box">
            <strong>Anmerkungen:</strong><br>
            {$report->notes ?? 'Keine'}
        </div>

        <div class="footer">
            <p>Erstellt am: {$report->created_at->format('d.m.Y H:i')} Uhr</p>
            <p>Systemreferenz: {$report->thread_id}</p>
        </div>
        HTML;
    }

    /**
     * Generate HTML for employment end report
     */
    private function generateEmploymentEndHtml(AuthorityReport $report): string
    {
        $employee = $report->employee;
        $certificate = $report->additionalCertificate;
        $function = $report->functionAssignment;

        return <<<HTML
        <style>
            h1 { font-size: 16pt; text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
            h2 { font-size: 12pt; margin-top: 15px; margin-bottom: 10px; border-bottom: 1px solid #666; }
            .field { margin: 8px 0; }
            .field-label { font-weight: bold; display: inline-block; width: 200px; }
            .field-value { display: inline-block; }
            .info-box { border: 1px solid #666; padding: 10px; margin: 15px 0; background-color: #f9f9f9; }
            .footer { margin-top: 30px; padding-top: 15px; border-top: 1px solid #666; font-size: 9pt; }
        </style>

        <h1>Meldung der Beendigung einer Beschäftigung</h1>
        <p style="text-align: center; font-size: 9pt; color: #666;">gemäß § 5 Abs. 2 TfV</p>

        <h2>Persönliche Daten</h2>
        <div class="field">
            <span class="field-label">Name, Vorname:</span>
            <span class="field-value">{$employee->last_name}, {$employee->first_name}</span>
        </div>
        <div class="field">
            <span class="field-label">Geburtsdatum:</span>
            <span class="field-value">{$employee->birth_date->format('d.m.Y')}</span>
        </div>

        <h2>Triebfahrzeugführerschein</h2>
        <div class="field">
            <span class="field-label">Zusatzbescheinigung Nr.:</span>
            <span class="field-value">{$certificate?->certificate_number ?? 'Nicht verfügbar'}</span>
        </div>

        <h2>Beschäftigung</h2>
        <div class="field">
            <span class="field-label">Funktion:</span>
            <span class="field-value">{$function->employeeFunction->name}</span>
        </div>
        <div class="field">
            <span class="field-label">Beginn der Beschäftigung:</span>
            <span class="field-value">{$function->assigned_at->format('d.m.Y')}</span>
        </div>
        <div class="field">
            <span class="field-label">Ende der Beschäftigung:</span>
            <span class="field-value">{$function->valid_until->format('d.m.Y')}</span>
        </div>

        <div class="info-box">
            <strong>Anmerkungen:</strong><br>
            {$report->notes ?? 'Keine'}
        </div>

        <div class="footer">
            <p>Erstellt am: {$report->created_at->format('d.m.Y H:i')} Uhr</p>
            <p>Systemreferenz: {$report->thread_id}</p>
        </div>
        HTML;
    }

    /**
     * Generate HTML for competence check report
     */
    private function generateCompetenceCheckHtml(AuthorityReport $report): string
    {
        $employee = $report->employee;
        $certificate = $report->additionalCertificate;
        $execution = $report->monitoringEventExecution;

        return <<<HTML
        <style>
            h1 { font-size: 16pt; text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
            h2 { font-size: 12pt; margin-top: 15px; margin-bottom: 10px; border-bottom: 1px solid #666; }
            .field { margin: 8px 0; }
            .field-label { font-weight: bold; display: inline-block; width: 200px; }
            .field-value { display: inline-block; }
            .info-box { border: 1px solid #666; padding: 10px; margin: 15px 0; background-color: #f9f9f9; }
            .footer { margin-top: 30px; padding-top: 15px; border-top: 1px solid #666; font-size: 9pt; }
            table { width: 100%; border-collapse: collapse; margin: 10px 0; }
            th, td { border: 1px solid #666; padding: 8px; text-align: left; }
            th { background-color: #f0f0f0; font-weight: bold; }
        </style>

        <h1>Meldung der Überprüfung der Fachkenntnisse</h1>
        <p style="text-align: center; font-size: 9pt; color: #666;">gemäß § 5 Abs. 3 TfV</p>

        <h2>Persönliche Daten</h2>
        <div class="field">
            <span class="field-label">Name, Vorname:</span>
            <span class="field-value">{$employee->last_name}, {$employee->first_name}</span>
        </div>
        <div class="field">
            <span class="field-label">Geburtsdatum:</span>
            <span class="field-value">{$employee->birth_date->format('d.m.Y')}</span>
        </div>

        <h2>Triebfahrzeugführerschein</h2>
        <div class="field">
            <span class="field-label">Zusatzbescheinigung Nr.:</span>
            <span class="field-value">{$certificate->certificate_number}</span>
        </div>

        <h2>Überprüfung</h2>
        <div class="field">
            <span class="field-label">Art der Überprüfung:</span>
            <span class="field-value">{$execution->name}</span>
        </div>
        <div class="field">
            <span class="field-label">Durchführungsdatum:</span>
            <span class="field-value">{$execution->completed_at?->format('d.m.Y') ?? $execution->updated_at->format('d.m.Y')}</span>
        </div>
        <div class="field">
            <span class="field-label">Gesamtbewertung:</span>
            <span class="field-value">{$execution->overall_score ? number_format($execution->overall_score, 1) . '/10.0' : 'Bestanden'}</span>
        </div>

        <div class="info-box">
            <strong>Anmerkungen:</strong><br>
            {$report->notes ?? $execution->notes ?? 'Keine'}
        </div>

        <div class="footer">
            <p>Erstellt am: {$report->created_at->format('d.m.Y H:i')} Uhr</p>
            <p>Systemreferenz: {$report->thread_id}</p>
        </div>
        HTML;
    }

    /**
     * Embed user signature into PDF
     */
    private function embedSignature(TCPDF $pdf, User $user): void
    {
        $signaturePath = storage_path('app/' . $user->signature_path);

        if (!file_exists($signaturePath)) {
            return;
        }

        // Add signature at bottom of current page
        $pageHeight = $pdf->getPageHeight();
        $x = 20;
        $y = $pageHeight - 50;

        // Add signature label
        $pdf->SetXY($x, $y);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(0, 5, 'Unterschrift:', 0, 1);

        // Add signature image
        $pdf->Image($signaturePath, $x, $y + 7, 50, 15, '', '', '', false, 300, '', false, false, 0);

        // Add user name below signature
        $pdf->SetXY($x, $y + 23);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->Cell(0, 5, $user->name, 0, 1);
        $pdf->Cell(0, 5, Carbon::now()->format('d.m.Y'), 0, 1);
    }
}
