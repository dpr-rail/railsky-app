<?php

use App\Models\AdditionalCertificate;
use App\Models\Employee;
use App\Models\OperationalDivision;
use App\Services\AdditionalCertificateService;

/*
 * Guards the TCPDF usage (HTML -> PDF). Without it, a TCPDF upgrade (7.x is a
 * rewrite) could break PDF generation while the rest of the suite stays green.
 */

it('renders a PDF from HTML with TCPDF (umlauts, A4 landscape)', function () {
    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(5, 5, 5);
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();
    $pdf->SetFont('helvetica', '', 10);
    $pdf->writeHTML('<h1>Zusatzbescheinigung</h1><table border="1"><tr><td>Müller</td><td>Straße</td></tr></table>', true, false, true, false, '');

    $output = $pdf->Output('test.pdf', 'S');

    expect(str_starts_with($output, '%PDF-'))->toBeTrue()
        ->and(strlen($output))->toBeGreaterThan(1000);
});

it('generates the additional certificate PDF for an employee', function () {
    createTenant();

    $division = OperationalDivision::create([
        'name' => 'Headquarters',
        'code' => 'HQ',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);
    $employee = Employee::factory()->create([
        'operational_division_id' => $division->id,
        'first_name' => 'Max',
        'last_name' => 'Müller',
    ]);
    AdditionalCertificate::factory()->create(['employee_id' => $employee->id]);

    $path = app(AdditionalCertificateService::class)->generateCertificate($employee);

    try {
        expect(file_exists($path))->toBeTrue()
            ->and(file_get_contents($path, false, null, 0, 5))->toBe('%PDF-')
            ->and(filesize($path))->toBeGreaterThan(1000);
    } finally {
        @unlink($path);
    }
});
