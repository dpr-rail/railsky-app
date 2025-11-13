<?php

namespace Tests\Unit;

use App\Models\AdditionalCertificate;
use App\Models\AuthorityReport;
use App\Models\Employee;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthorityReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorityReportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AuthorityReportService $service;

    protected Tenant $tenant;

    protected User $user;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(AuthorityReportService::class);

        // Create test tenant and user
        $this->tenant = Tenant::factory()->create();
        $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->employee = Employee::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    public function test_creates_employment_start_draft(): void
    {
        $certificate = AdditionalCertificate::factory()->create([
            'employee_id' => $this->employee->id,
            'status' => 'valid',
        ]);

        $report = $this->service->createEmploymentStartDraft($this->employee, $certificate);

        $this->assertInstanceOf(AuthorityReport::class, $report);
        $this->assertEquals(AuthorityReport::TYPE_EMPLOYMENT_START, $report->report_type);
        $this->assertEquals(AuthorityReport::STATUS_DRAFT, $report->status);
        $this->assertEquals($this->employee->id, $report->employee_id);
        $this->assertEquals($certificate->id, $report->additional_certificate_id);
        $this->assertDatabaseHas('authority_reports', [
            'id' => $report->id,
            'report_type' => AuthorityReport::TYPE_EMPLOYMENT_START,
        ]);
    }

    public function test_creates_employment_end_draft(): void
    {
        $report = $this->service->createEmploymentEndDraft($this->employee);

        $this->assertInstanceOf(AuthorityReport::class, $report);
        $this->assertEquals(AuthorityReport::TYPE_EMPLOYMENT_END, $report->report_type);
        $this->assertEquals(AuthorityReport::STATUS_DRAFT, $report->status);
        $this->assertEquals($this->employee->id, $report->employee_id);
    }

    public function test_creates_competence_check_draft(): void
    {
        $execution = EmployeeMonitoringEventExecution::factory()->create([
            'status' => 'completed',
        ]);

        $report = $this->service->createCompetenceCheckDraft($this->employee, $execution);

        $this->assertInstanceOf(AuthorityReport::class, $report);
        $this->assertEquals(AuthorityReport::TYPE_COMPETENCE_CHECK, $report->report_type);
        $this->assertEquals(AuthorityReport::STATUS_DRAFT, $report->status);
        $this->assertEquals($this->employee->id, $report->employee_id);
        $this->assertEquals($execution->id, $report->employee_monitoring_event_execution_id);
    }

    public function test_creates_informal_correspondence_draft(): void
    {
        $report = $this->service->createInformalCorrespondenceDraft(
            $this->employee,
            'Test Subject',
            'Test Body'
        );

        $this->assertInstanceOf(AuthorityReport::class, $report);
        $this->assertEquals(AuthorityReport::TYPE_INFORMAL, $report->report_type);
        $this->assertEquals(AuthorityReport::STATUS_DRAFT, $report->status);
        $this->assertEquals($this->employee->id, $report->employee_id);
        $this->assertEquals('Test Subject', $report->subject);
        $this->assertEquals('Test Body', $report->body);
    }

    public function test_queues_report_for_sending(): void
    {
        $report = AuthorityReport::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => AuthorityReport::STATUS_DRAFT,
        ]);

        $this->service->queueReport($report, $this->user);

        $this->assertEquals(AuthorityReport::STATUS_QUEUED, $report->fresh()->status);
    }

    public function test_validates_employment_start_requires_valid_certificate(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Certificate must be valid or in progress');

        $certificate = AdditionalCertificate::factory()->create([
            'employee_id' => $this->employee->id,
            'status' => 'expired',
        ]);

        $this->service->createEmploymentStartDraft($this->employee, $certificate);
    }

    public function test_thread_id_generation(): void
    {
        $report = AuthorityReport::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $threadId = $report->generateThreadId();

        $this->assertStringContainsString('RAIL', $threadId);
        $this->assertStringContainsString((string) $this->tenant->id, $threadId);
        $this->assertStringContainsString((string) $report->id, $threadId);
    }

    public function test_report_can_send_when_in_draft_status(): void
    {
        $report = AuthorityReport::factory()->create([
            'status' => AuthorityReport::STATUS_DRAFT,
        ]);

        $this->assertTrue($report->canSend());
    }

    public function test_report_cannot_send_when_already_sent(): void
    {
        $report = AuthorityReport::factory()->create([
            'status' => AuthorityReport::STATUS_SENT,
        ]);

        $this->assertFalse($report->canSend());
    }

    public function test_report_scopes_work_correctly(): void
    {
        AuthorityReport::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => AuthorityReport::STATUS_DRAFT,
        ]);

        AuthorityReport::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => AuthorityReport::STATUS_SENT,
        ]);

        AuthorityReport::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => AuthorityReport::STATUS_FAILED,
        ]);

        $this->assertEquals(1, AuthorityReport::drafts()->count());
        $this->assertEquals(1, AuthorityReport::sent()->count());
        $this->assertEquals(1, AuthorityReport::failed()->count());
    }

    public function test_formal_and_informal_report_distinction(): void
    {
        AuthorityReport::factory()->create([
            'tenant_id' => $this->tenant->id,
            'report_type' => AuthorityReport::TYPE_EMPLOYMENT_START,
        ]);

        AuthorityReport::factory()->create([
            'tenant_id' => $this->tenant->id,
            'report_type' => AuthorityReport::TYPE_INFORMAL,
        ]);

        $this->assertEquals(1, AuthorityReport::formal()->count());
        $this->assertEquals(1, AuthorityReport::informal()->count());
    }
}
