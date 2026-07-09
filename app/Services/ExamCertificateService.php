<?php

namespace App\Services;

use App\Helpers\HtmlSanitizer;
use App\Models\Employee;
use App\Models\ExamAssessment;
use App\Models\ExamCertificate;
use App\Models\ExamCertificateLayout;
use App\Models\ExamType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ExamCertificateService
{
    /**
     * Create certificate from approved assessments
     */
    public function createCertificate(
        Employee $employee,
        ExamType $examType,
        array $assessmentIds,
        int $layoutId,
        int $issuedByUserId,
        ?string $validUntil = null
    ): ExamCertificate {
        DB::beginTransaction();

        try {
            // Verify all assessments are approved and belong to employee
            $assessments = ExamAssessment::whereIn('id', $assessmentIds)
                ->approved()
                ->with('examSession.examRegistration')
                ->get();

            if ($assessments->count() !== count($assessmentIds)) {
                throw new \Exception('Some assessments are not approved or do not exist');
            }

            foreach ($assessments as $assessment) {
                if ($assessment->examSession->examRegistration->employee_id !== $employee->id) {
                    throw new \Exception('All assessments must belong to the same employee');
                }

                if ($assessment->examSession->examRegistration->exam_type_id !== $examType->id) {
                    throw new \Exception('All assessments must be for the same exam type');
                }
            }

            // Get authority code (from tenant or system setting)
            $authorityCode = $this->getAuthorityCode();

            // Generate certificate number
            $certificateNumber = ExamCertificate::generateCertificateNumber(
                $authorityCode,
                $examType->code
            );

            // Compile certificate data
            $certificateData = $this->compileCertificateData($employee, $examType, $assessments);

            // Create certificate
            $certificate = ExamCertificate::create([
                'employee_id' => $employee->id,
                'exam_type_id' => $examType->id,
                'exam_certificate_layout_id' => $layoutId,
                'certificate_number' => $certificateNumber,
                'issue_date' => now()->toDateString(),
                'valid_until' => $validUntil,
                'included_assessments' => $assessmentIds,
                'certificate_data' => $certificateData,
                'issued_by_user_id' => $issuedByUserId,
                'status' => 'draft',
            ]);

            DB::commit();

            return $certificate;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Compile certificate data from assessments
     */
    protected function compileCertificateData(Employee $employee, ExamType $examType, Collection $assessments): array
    {
        $data = [
            'employee' => [
                'name' => $employee->first_name.' '.$employee->last_name,
                'personnel_number' => $employee->personnel_number,
                'date_of_birth' => $employee->date_of_birth?->format('d.m.Y'),
            ],
            'exam_type' => [
                'name' => $examType->name,
                'code' => $examType->code,
                'description' => $examType->description,
            ],
            'assessments' => [],
        ];

        foreach ($assessments as $assessment) {
            $session = $assessment->examSession;
            $registration = $session->examRegistration;

            $data['assessments'][] = [
                'sequence_name' => $registration->examTypeSequence->name,
                'exam_date' => $session->scheduled_date->format('d.m.Y'),
                'result' => $assessment->result,
                'examiners' => $session->examiners->map(function ($examiner) {
                    return [
                        'name' => $examiner->examiner->first_name.' '.$examiner->examiner->last_name,
                        'role' => $examiner->role,
                    ];
                })->toArray(),
            ];
        }

        return $data;
    }

    /**
     * Get authority code for certificate numbering
     */
    protected function getAuthorityCode(): string
    {
        // TODO: This should come from tenant settings or system configuration
        // For now, return a default value
        return 'RAIL';
    }

    /**
     * Issue certificate (change status to issued and generate PDF)
     */
    public function issueCertificate(ExamCertificate $certificate): void
    {
        if ($certificate->status !== 'draft') {
            throw new \Exception('Only draft certificates can be issued');
        }

        DB::beginTransaction();

        try {
            // Generate PDF
            $pdfPath = $this->generateCertificatePDF($certificate);

            // Update certificate
            $certificate->status = 'issued';
            $certificate->pdf_path = $pdfPath;
            $certificate->save();

            DB::commit();

            // TODO: Send notification to employee
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Generate PDF for certificate
     */
    protected function generateCertificatePDF(ExamCertificate $certificate): string
    {
        $layout = $certificate->certificateLayout;

        if (! $layout) {
            throw new \Exception('No certificate layout assigned');
        }

        // Generate HTML from layout
        $html = $this->renderCertificateHTML($certificate, $layout);

        // Generate PDF
        $pdf = Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->setOption('margin-top', 0)
            ->setOption('margin-bottom', 0)
            ->setOption('margin-left', 0)
            ->setOption('margin-right', 0);

        // Save to storage
        $filename = 'certificates/'.$certificate->certificate_number.'.pdf';
        $pdfContent = $pdf->output();

        Storage::disk('local')->put($filename, $pdfContent);

        return $filename;
    }

    /**
     * Render certificate HTML from layout
     */
    protected function renderCertificateHTML(ExamCertificate $certificate, ExamCertificateLayout $layout): string
    {
        $layoutConfig = $layout->layout_config;
        $data = $certificate->certificate_data;

        // Start with header
        $html = '<html><head><style>
            @page { margin: 0; }
            body { margin: 0; padding: 0; font-family: Arial, sans-serif; }
            .header { '.($layoutConfig['header_style'] ?? '').' }
            .footer { '.($layoutConfig['footer_style'] ?? '').' }
            .content { padding: 40px; }
            .certificate-number { font-size: 14px; font-weight: bold; }
            .employee-name { font-size: 24px; font-weight: bold; margin: 20px 0; }
            .exam-type { font-size: 18px; margin: 10px 0; }
            .assessments { margin-top: 30px; }
            .assessment-item { margin: 15px 0; padding: 10px; border-bottom: 1px solid #ccc; }
        </style></head><body>';

        // Header
        if ($layout->header_html) {
            $html .= '<div class="header">'.HtmlSanitizer::sanitize($layout->header_html).'</div>';
        }

        // Content
        $html .= '<div class="content">';

        // Certificate number
        $html .= '<div class="certificate-number">Certificate No.: '.$certificate->certificate_number.'</div>';

        // Employee info
        $html .= '<div class="employee-name">'.$data['employee']['name'].'</div>';
        $html .= '<div>Personnel Number: '.$data['employee']['personnel_number'].'</div>';

        if (isset($data['employee']['date_of_birth'])) {
            $html .= '<div>Date of Birth: '.$data['employee']['date_of_birth'].'</div>';
        }

        // Exam type
        $html .= '<div class="exam-type">Exam Type: '.$data['exam_type']['name'].'</div>';

        // Assessments
        $html .= '<div class="assessments"><h3>Completed Examinations:</h3>';

        foreach ($data['assessments'] as $assessment) {
            $html .= '<div class="assessment-item">';
            $html .= '<div><strong>'.$assessment['sequence_name'].'</strong></div>';
            $html .= '<div>Date: '.$assessment['exam_date'].'</div>';
            $html .= '<div>Result: '.ucfirst($assessment['result']).'</div>';

            if (! empty($assessment['examiners'])) {
                $html .= '<div>Examiners: ';
                $examinerNames = array_map(function ($examiner) {
                    return $examiner['name'].' ('.$examiner['role'].')';
                }, $assessment['examiners']);
                $html .= implode(', ', $examinerNames);
                $html .= '</div>';
            }

            $html .= '</div>';
        }

        $html .= '</div>';

        // Issue info
        $html .= '<div style="margin-top: 40px;">';
        $html .= '<div>Issue Date: '.$certificate->issue_date->format('d.m.Y').'</div>';

        if ($certificate->valid_until) {
            $html .= '<div>Valid Until: '.$certificate->valid_until->format('d.m.Y').'</div>';
        }

        $html .= '</div>';

        $html .= '</div>'; // End content

        // Footer
        if ($layout->footer_html) {
            $html .= '<div class="footer">'.HtmlSanitizer::sanitize($layout->footer_html).'</div>';
        }

        $html .= '</body></html>';

        return $html;
    }

    /**
     * Revoke certificate
     */
    public function revokeCertificate(ExamCertificate $certificate, string $reason): void
    {
        if ($certificate->status !== 'issued') {
            throw new \Exception('Only issued certificates can be revoked');
        }

        $certificate->revoke($reason);

        // TODO: Send notification to employee
    }

    /**
     * Get certificates for employee
     */
    public function getEmployeeCertificates(Employee $employee, bool $onlyValid = false): Collection
    {
        $query = ExamCertificate::where('employee_id', $employee->id)
            ->with(['examType', 'certificateLayout']);

        if ($onlyValid) {
            $query->valid();
        }

        return $query->orderBy('issue_date', 'desc')->get();
    }

    /**
     * Download certificate PDF
     */
    public function downloadCertificatePDF(ExamCertificate $certificate): string
    {
        if (! $certificate->pdf_path) {
            throw new \Exception('Certificate PDF has not been generated');
        }

        if (! Storage::disk('local')->exists($certificate->pdf_path)) {
            throw new \Exception('Certificate PDF file not found');
        }

        return Storage::disk('local')->path($certificate->pdf_path);
    }

    /**
     * Get available assessments for certificate creation
     */
    public function getAvailableAssessments(Employee $employee, ExamType $examType): Collection
    {
        // Get approved assessments that are not yet included in any issued certificate
        $includedAssessmentIds = ExamCertificate::where('employee_id', $employee->id)
            ->where('exam_type_id', $examType->id)
            ->whereIn('status', ['issued', 'draft'])
            ->get()
            ->pluck('included_assessments')
            ->flatten()
            ->unique()
            ->toArray();

        return ExamAssessment::approved()
            ->passed()
            ->whereHas('examSession.examRegistration', function ($query) use ($employee, $examType) {
                $query->where('employee_id', $employee->id)
                    ->where('exam_type_id', $examType->id);
            })
            ->whereNotIn('id', $includedAssessmentIds)
            ->with(['examSession.examRegistration.examTypeSequence'])
            ->get();
    }
}
