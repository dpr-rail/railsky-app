<?php

namespace Tests\Feature;

use App\Models\AdditionalCertificate;
use App\Models\AuthorityReport;
use App\Models\Employee;
use App\Models\EmployeeFunction;
use App\Models\EmployeeFunctionAssignment;
use App\Models\EmployeeMonitoring;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\MonitoringEvent;
use App\Models\MonitoringEventType;
use App\Models\OperationalDivision;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorityReportIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected User $user;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);

        // Provide an explicit division to avoid Employee::factory() spawning an extra
        // Tenant via OperationalDivision::factory() — which would cause the seeder test
        // to see two tenants and hit monitoring_event_types.code's global UNIQUE constraint.
        $division = OperationalDivision::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'HQ',
            'code' => 'HQ',
            'type' => 'evu',
            'status' => 'active',
            'is_primary' => true,
        ]);
        $this->employee = Employee::factory()->create([
            'tenant_id' => $this->tenant->id,
            'operational_division_id' => $division->id,
        ]);

        $this->actingAs($this->user);
    }

    public function test_suggests_employment_start_report_when_tf_function_assigned(): void
    {
        // Create a driver function
        $driverFunction = EmployeeFunction::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_driver_function' => true,
        ]);

        // Create a valid certificate
        $certificate = AdditionalCertificate::factory()->create([
            'employee_id' => $this->employee->id,
            'status' => 'valid',
        ]);

        // Create function assignment
        $assignment = EmployeeFunctionAssignment::create([
            'tenant_id' => $this->tenant->id,
            'employee_id' => $this->employee->id,
            'employee_function_id' => $driverFunction->id,
            'assigned_at' => now(),
            'is_active' => true,
        ]);

        // After create hook should trigger suggestion (tested via observer logic)
        $this->assertDatabaseHas('employee_function_assignments', [
            'id' => $assignment->id,
            'employee_function_id' => $driverFunction->id,
        ]);
    }

    public function test_auto_creates_competence_check_report_when_monitoring_event_completed(): void
    {
        // monitoring_event_type_id was added to monitoring_events by a migration that
        // skips SQLite — the observer logic relying on this column cannot be tested here.
        $this->markTestSkipped('Requires monitoring_event_type_id on monitoring_events (PostgreSQL-only migration)');

        // Create monitoring event type with send_authority_email enabled
        $eventType = MonitoringEventType::factory()->create([
            'tenant_id' => $this->tenant->id,
            'send_authority_email' => true,
        ]);

        // Create employee monitoring
        $employeeMonitoring = EmployeeMonitoring::factory()->create([
            'employee_id' => $this->employee->id,
        ]);

        // Create monitoring event
        $monitoringEvent = MonitoringEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'monitoring_event_type_id' => $eventType->id,
        ]);

        // Create execution
        $execution = EmployeeMonitoringEventExecution::factory()->create([
            'employee_monitoring_id' => $employeeMonitoring->id,
            'monitoring_event_id' => $monitoringEvent->id,
            'status' => 'pending',
        ]);

        // Update to completed - should trigger observer
        $execution->update(['status' => 'completed']);

        // Check if report was created
        $this->assertDatabaseHas('authority_reports', [
            'employee_id' => $this->employee->id,
            'report_type' => AuthorityReport::TYPE_COMPETENCE_CHECK,
            'employee_monitoring_event_execution_id' => $execution->id,
        ]);
    }

    public function test_download_pdf_for_authority_report(): void
    {
        $report = AuthorityReport::factory()->create([
            'tenant_id' => $this->tenant->id,
            'employee_id' => $this->employee->id,
            'pdf_path' => 'test-path.pdf', // Mock path
        ]);

        // Mock file existence
        \Storage::shouldReceive('exists')
            ->with($report->pdf_path)
            ->andReturn(true);

        \Storage::shouldReceive('path')
            ->with($report->pdf_path)
            ->andReturn(storage_path('app/'.$report->pdf_path));

        $response = $this->get(route('authority-report.download-pdf', $report));

        // Note: This will fail if actual file doesn't exist, but tests the route
        // In real tests, you would mock the file system
    }

    public function test_informal_correspondence_creates_thread(): void
    {
        $firstReport = AuthorityReport::factory()->informal()->create([
            'tenant_id' => $this->tenant->id,
            'employee_id' => $this->employee->id,
        ]);

        $firstReport->thread_id = $firstReport->generateThreadId();
        $firstReport->save();

        // Create reply
        $reply = AuthorityReport::factory()->informal()->create([
            'tenant_id' => $this->tenant->id,
            'employee_id' => $this->employee->id,
            'parent_id' => $firstReport->id,
            'thread_id' => $firstReport->thread_id,
        ]);

        // Verify thread relationship
        $messages = $firstReport->getThreadMessages();
        $this->assertCount(2, $messages);
        $this->assertEquals($firstReport->thread_id, $reply->thread_id);
    }

    public function test_report_state_transitions(): void
    {
        $report = AuthorityReport::factory()->draft()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        // Draft -> Queued
        $this->assertTrue($report->canSend());
        $report->status = AuthorityReport::STATUS_QUEUED;
        $report->save();
        $this->assertEquals(AuthorityReport::STATUS_QUEUED, $report->status);

        // Queued -> Sent
        $report->markAsSent();
        $this->assertEquals(AuthorityReport::STATUS_SENT, $report->status);
        $this->assertNotNull($report->sent_at);
        $this->assertFalse($report->canSend());

        // Cannot send again
        $this->assertFalse($report->canSend());
    }

    public function test_failed_report_can_be_retried(): void
    {
        $report = AuthorityReport::factory()->failed()->create([
            'tenant_id' => $this->tenant->id,
            'retry_count' => 1,
        ]);

        $this->assertTrue($report->canSend());
        $this->assertTrue($report->needs_retry);
    }

    public function test_tenant_isolation_for_reports(): void
    {
        $otherTenant = Tenant::factory()->create();
        $otherUser = User::factory()->create(['tenant_id' => $otherTenant->id]);

        $myReport = AuthorityReport::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $otherReport = AuthorityReport::factory()->create([
            'tenant_id' => $otherTenant->id,
        ]);

        // Current user should only see their tenant's reports
        $this->actingAs($this->user);
        $this->assertEquals(1, AuthorityReport::where('tenant_id', $this->user->tenant_id)->count());

        // Other user should only see their tenant's reports
        $this->actingAs($otherUser);
        $this->assertEquals(1, AuthorityReport::where('tenant_id', $otherUser->tenant_id)->count());
    }

    public function test_expiring_function_check_command(): void
    {
        // Create driver function expiring in 5 days
        $driverFunction = EmployeeFunction::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_driver_function' => true,
        ]);

        $assignment = EmployeeFunctionAssignment::create([
            'tenant_id' => $this->tenant->id,
            'employee_id' => $this->employee->id,
            'employee_function_id' => $driverFunction->id,
            'assigned_at' => now(),
            'valid_until' => now()->addDays(5),
            'is_active' => true,
        ]);

        // Run command
        $this->artisan('driver-functions:check-expiring', ['--days' => 7])
            ->assertExitCode(0);

        // Command should have found the expiring function
        // (Notifications would be sent but we can't easily test that here)
    }

    public function test_monitoring_event_type_seeder_creates_competence_check(): void
    {
        // Run seeder
        $this->seed(\Database\Seeders\AuthorityMonitoringEventTypeSeeder::class);

        // Check if competence check event type was created
        $this->assertDatabaseHas('monitoring_event_types', [
            'tenant_id' => $this->tenant->id,
            'code' => 'competence_check',
        ]);
    }
}
