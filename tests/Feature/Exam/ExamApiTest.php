<?php

use App\Models\Employee;
use App\Models\ExamAssessmentApproval;
use App\Models\ExamAssessmentForm;
use App\Models\ExamRegistration;
use App\Models\ExamSession;
use App\Models\ExamSessionExaminer;
use App\Models\ExamType;
use App\Models\InstalledModule;
use App\Models\User;
use App\Services\ExamAssessmentService;
use App\Services\ModuleAccessService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

function enableExamApiAccess(): void
{
    foreach ([
        ['code' => 'mobile_app_access', 'item_type' => 'feature', 'parent_module_code' => null],
        ['code' => 'personal_management', 'item_type' => 'module', 'parent_module_code' => null],
        ['code' => 'exam_organization', 'item_type' => 'feature', 'parent_module_code' => 'personal_management'],
    ] as $module) {
        InstalledModule::query()->updateOrInsert(
            ['code' => $module['code']],
            [
                'name' => $module['code'],
                'item_type' => $module['item_type'],
                'parent_module_code' => $module['parent_module_code'],
                'is_enabled' => true,
            ]
        );
    }

    app(ModuleAccessService::class)->clearCache();
}

function examUser(): array
{
    $employee = Employee::factory()->create();
    $user = User::factory()->create(['employee_id' => $employee->id, 'is_active' => true]);
    $employee->update(['user_id' => $user->id]);

    return [$employee, $user, $user->createToken('Test Device')->plainTextToken];
}

function examHeaders(string $token): array
{
    return ['Authorization' => 'Bearer '.$token];
}

/**
 * Issue a request as the owner of $token. The sanctum guard caches the first
 * resolved user for the rest of a test, so it is reset before each request.
 */
function examAs(string $token): TestCase
{
    app('auth')->forgetGuards();

    return test()->withHeaders(examHeaders($token));
}

/** Assessment form with a pass_fail field (must pass) and a required number field (minimum 60). */
function createExamForm(ExamType $type, array $flags = []): ExamAssessmentForm
{
    return ExamAssessmentForm::create(array_merge([
        'exam_type_id' => $type->id,
        'name' => 'Practical exam',
        'schema' => [
            [
                'field_name' => 'driving',
                'field_type' => 'pass_fail',
                'label' => 'Driving',
                'required' => true,
                'has_passing_criterion' => true,
                'passing_criterion_type' => 'must_be_true',
            ],
            [
                'field_name' => 'score',
                'field_type' => 'number',
                'label' => 'Score',
                'required' => true,
                'has_passing_criterion' => true,
                'passing_criterion_type' => 'minimum_value',
                'passing_threshold' => 60,
            ],
            ['field_name' => 'remarks', 'field_type' => 'textarea', 'label' => 'Remarks'],
        ],
        'requires_all_examiners_approval' => true,
        'requires_manager_approval' => false,
        'is_active' => true,
    ], $flags));
}

beforeEach(function () {
    createTenant();
    enableExamApiAccess();

    [$this->leadEmployee, $this->leadUser, $this->leadToken] = examUser();
    [$this->coEmployee, $this->coUser, $this->coToken] = examUser();
    [$this->outsiderEmployee, $this->outsiderUser, $this->outsiderToken] = examUser();

    $this->examType = ExamType::factory()->create();
    $this->form = createExamForm($this->examType);

    $this->candidate = Employee::factory()->create();
    $this->registration = ExamRegistration::factory()->create([
        'employee_id' => $this->candidate->id,
        'exam_type_id' => $this->examType->id,
        'status' => 'scheduled',
    ]);

    $this->session = ExamSession::factory()->create([
        'exam_registration_id' => $this->registration->id,
        'exam_type_id' => $this->examType->id,
        'status' => 'scheduled',
    ]);

    ExamSessionExaminer::create([
        'exam_session_id' => $this->session->id,
        'examiner_employee_id' => $this->leadEmployee->id,
        'role' => 'lead',
    ]);
    ExamSessionExaminer::create([
        'exam_session_id' => $this->session->id,
        'examiner_employee_id' => $this->coEmployee->id,
        'role' => 'co_examiner',
    ]);
});

it('lists the sessions of an examiner with candidate, examiners and form schema', function () {
    $response = examAs($this->leadToken)->getJson('/api/v1/exams/sessions');

    $response->assertOk();
    $data = $response->json('data');
    expect($data)->toHaveCount(1);
    expect($data[0]['id'])->toBe($this->session->id)
        ->and($data[0]['my_role'])->toBe('lead')
        ->and($data[0]['can_start'])->toBeTrue()
        ->and($data[0]['candidate']['id'])->toBe($this->candidate->id)
        ->and($data[0]['examiners'])->toHaveCount(2)
        ->and($data[0]['assessment_forms'][0]['schema'])->toHaveCount(3)
        ->and($data[0]['assessment'])->toBeNull();
});

it('does not list sessions of other examiners', function () {
    examAs($this->outsiderToken)
        ->getJson('/api/v1/exams/sessions')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('is blocked when the exam_organization feature is disabled', function () {
    InstalledModule::where('code', 'exam_organization')->update(['is_enabled' => false]);
    app(ModuleAccessService::class)->clearCache();

    examAs($this->leadToken)
        ->getJson('/api/v1/exams/sessions')
        ->assertForbidden();
});

it('maps the exam_organization feature to the exams app module', function () {
    $modules = examAs($this->leadToken)
        ->getJson('/api/v1/user/modules')
        ->assertOk()
        ->json('modules');

    expect($modules)->toContain('exams');
});

it('lets an examiner start a scheduled session but not an outsider', function () {
    examAs($this->outsiderToken)
        ->postJson("/api/v1/exams/sessions/{$this->session->id}/start")
        ->assertForbidden();

    examAs($this->coToken)
        ->postJson("/api/v1/exams/sessions/{$this->session->id}/start")
        ->assertOk()
        ->assertJsonPath('data.status', 'in_progress');

    // starting twice is a business-rule conflict
    examAs($this->coToken)
        ->postJson("/api/v1/exams/sessions/{$this->session->id}/start")
        ->assertStatus(409);
});

it('only lets the lead examiner record the assessment and derives the result', function () {
    $this->session->update(['status' => 'in_progress']);
    $url = "/api/v1/exams/sessions/{$this->session->id}/assessment";

    examAs($this->coToken)
        ->putJson($url, ['assessment_data' => ['driving' => true, 'score' => 80]])
        ->assertForbidden();

    examAs($this->leadToken)
        ->putJson($url, ['assessment_data' => ['driving' => true, 'score' => 80]])
        ->assertOk()
        ->assertJsonPath('data.assessment.result', 'passed')
        ->assertJsonPath('data.assessment.status', 'draft');

    // updating the same draft recomputes the result
    examAs($this->leadToken)
        ->putJson($url, ['assessment_data' => ['driving' => true, 'score' => 40]])
        ->assertOk()
        ->assertJsonPath('data.assessment.result', 'failed');

    // a missing required field keeps the result pending
    examAs($this->leadToken)
        ->putJson($url, ['assessment_data' => ['driving' => true]])
        ->assertOk()
        ->assertJsonPath('data.assessment.result', 'pending');

    expect(ExamSession::find($this->session->id)->assessment)->not->toBeNull();
});

it('flags operational danger as failed', function () {
    $this->session->update(['status' => 'in_progress']);

    examAs($this->leadToken)
        ->putJson("/api/v1/exams/sessions/{$this->session->id}/assessment", [
            'assessment_data' => ['driving' => true, 'score' => 90, 'driving_operational_danger' => true],
        ])
        ->assertOk()
        ->assertJsonPath('data.assessment.result', 'failed');
});

it('rejects an assessment record when the session is not in progress', function () {
    examAs($this->leadToken)
        ->putJson("/api/v1/exams/sessions/{$this->session->id}/assessment", [
            'assessment_data' => ['driving' => true, 'score' => 80],
        ])
        ->assertStatus(409);
});

it('requires the second examiner to confirm the result entered by the first', function () {
    $this->session->update(['status' => 'in_progress']);

    examAs($this->leadToken)
        ->putJson("/api/v1/exams/sessions/{$this->session->id}/assessment", [
            'assessment_data' => ['driving' => true, 'score' => 80],
        ])->assertOk();
    $assessmentId = $this->session->fresh()->assessment->id;

    $submit = examAs($this->leadToken)
        ->postJson("/api/v1/exams/assessments/{$assessmentId}/submit")
        ->assertOk();

    // the lead's own step is done, the co-examiner still has to confirm
    $submit->assertJsonPath('data.assessment.status', 'pending_examiner_approval');
    $coStepId = examAs($this->coToken)
        ->getJson('/api/v1/exams/sessions')
        ->json('data.0.my_pending_approval_id');
    expect($coStepId)->not->toBeNull();

    // the lead has nothing left to decide, the session is not completed yet
    examAs($this->leadToken)
        ->getJson('/api/v1/exams/sessions')
        ->assertJsonPath('data.0.my_pending_approval_id', null);
    expect($this->session->fresh()->status)->toBe('in_progress');

    // an outsider cannot confirm
    examAs($this->outsiderToken)
        ->postJson("/api/v1/exams/approvals/{$coStepId}/approve")
        ->assertForbidden();

    examAs($this->coToken)
        ->postJson("/api/v1/exams/approvals/{$coStepId}/approve", ['comments' => 'Agreed'])
        ->assertOk()
        ->assertJsonPath('data.assessment.status', 'approved')
        ->assertJsonPath('data.status', 'completed');

    expect($this->registration->fresh()->status)->toBe('completed');
});

it('completes the session right away when only one examiner has to approve', function () {
    $this->form->update(['requires_all_examiners_approval' => false]);
    $this->session->update(['status' => 'in_progress']);

    examAs($this->leadToken)
        ->putJson("/api/v1/exams/sessions/{$this->session->id}/assessment", [
            'assessment_data' => ['driving' => true, 'score' => 80],
        ])->assertOk();
    $assessmentId = $this->session->fresh()->assessment->id;

    examAs($this->leadToken)
        ->postJson("/api/v1/exams/assessments/{$assessmentId}/submit")
        ->assertOk()
        ->assertJsonPath('data.assessment.status', 'approved')
        ->assertJsonPath('data.status', 'completed');
});

it('refuses to submit an incomplete assessment', function () {
    $this->session->update(['status' => 'in_progress']);

    examAs($this->leadToken)
        ->putJson("/api/v1/exams/sessions/{$this->session->id}/assessment", [
            'assessment_data' => ['driving' => true],
        ])->assertOk();
    $assessmentId = $this->session->fresh()->assessment->id;

    examAs($this->leadToken)
        ->postJson("/api/v1/exams/assessments/{$assessmentId}/submit")
        ->assertStatus(422);
});

it('lets the lead correct and resubmit after the co-examiner rejected', function () {
    $this->session->update(['status' => 'in_progress']);
    $url = "/api/v1/exams/sessions/{$this->session->id}/assessment";

    examAs($this->leadToken)
        ->putJson($url, ['assessment_data' => ['driving' => true, 'score' => 80]])->assertOk();
    $assessmentId = $this->session->fresh()->assessment->id;
    examAs($this->leadToken)
        ->postJson("/api/v1/exams/assessments/{$assessmentId}/submit")->assertOk();

    $coStepId = examAs($this->coToken)
        ->getJson('/api/v1/exams/sessions')
        ->json('data.0.my_pending_approval_id');

    // a reason is mandatory
    examAs($this->coToken)
        ->postJson("/api/v1/exams/approvals/{$coStepId}/reject", [])
        ->assertStatus(422);

    examAs($this->coToken)
        ->postJson("/api/v1/exams/approvals/{$coStepId}/reject", ['comments' => 'Score does not match'])
        ->assertOk()
        ->assertJsonPath('data.assessment.status', 'rejected');

    // the rejection reason stays visible to the lead
    examAs($this->leadToken)
        ->getJson('/api/v1/exams/sessions')
        ->assertJsonPath('data.0.can_write_assessment', true)
        ->assertJsonPath('data.0.assessment.approvals.1.comments', 'Score does not match');

    // correct and resubmit: the workflow starts from scratch
    examAs($this->leadToken)
        ->putJson($url, ['assessment_data' => ['driving' => true, 'score' => 65]])->assertOk();
    examAs($this->leadToken)
        ->postJson("/api/v1/exams/assessments/{$assessmentId}/submit")
        ->assertOk()
        ->assertJsonPath('data.assessment.status', 'pending_examiner_approval');

    $newCoStepId = examAs($this->coToken)
        ->getJson('/api/v1/exams/sessions')
        ->json('data.0.my_pending_approval_id');

    examAs($this->coToken)
        ->postJson("/api/v1/exams/approvals/{$newCoStepId}/approve")
        ->assertOk()
        ->assertJsonPath('data.assessment.status', 'approved');
});

it('requires the manager step when the form demands it', function () {
    $this->form->update(['requires_manager_approval' => true]);
    [, $managerUser, $managerToken] = examUser();
    $managerUser->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    $this->session->update(['status' => 'in_progress']);

    examAs($this->leadToken)
        ->putJson("/api/v1/exams/sessions/{$this->session->id}/assessment", [
            'assessment_data' => ['driving' => true, 'score' => 80],
        ])->assertOk();
    $assessmentId = $this->session->fresh()->assessment->id;
    examAs($this->leadToken)
        ->postJson("/api/v1/exams/assessments/{$assessmentId}/submit")->assertOk();

    // the manager cannot decide before the co-examiner confirmed
    $managerStep = ExamAssessmentApproval::where('exam_assessment_id', $assessmentId)
        ->where('approver_type', 'manager')->first();
    examAs($managerToken)
        ->postJson("/api/v1/exams/approvals/{$managerStep->id}/approve")
        ->assertStatus(409);

    $coStepId = examAs($this->coToken)
        ->getJson('/api/v1/exams/sessions')->json('data.0.my_pending_approval_id');
    examAs($this->coToken)
        ->postJson("/api/v1/exams/approvals/{$coStepId}/approve")
        ->assertOk()
        ->assertJsonPath('data.assessment.status', 'pending_manager_approval');

    // examiners cannot decide the manager step
    examAs($this->coToken)
        ->postJson("/api/v1/exams/approvals/{$managerStep->id}/approve")
        ->assertForbidden();

    examAs($managerToken)
        ->postJson("/api/v1/exams/approvals/{$managerStep->id}/approve")
        ->assertOk()
        ->assertJsonPath('data.assessment.status', 'approved');
});

it('submits and confirms through the same service path as the web admin', function () {
    $this->session->update(['status' => 'in_progress']);
    $service = app(ExamAssessmentService::class);

    $assessment = $service->createAssessment(
        $this->session,
        $this->form->id,
        ['driving' => true, 'score' => 75],
        'passed',
        $this->leadUser->id
    );

    expect($assessment->created_by_examiner_id)->toBe($this->leadEmployee->id)
        ->and($assessment->created_by_user_id)->toBe($this->leadUser->id);

    $service->submitAsLead($assessment, $this->leadUser);
    $assessment->refresh();

    expect($assessment->status)->toBe('pending_examiner_approval');
    $step = $service->pendingStepFor($this->coUser, $assessment);
    expect($step)->not->toBeNull()
        ->and($service->pendingStepFor($this->leadUser, $assessment))->toBeNull()
        ->and($service->pendingStepFor($this->outsiderUser, $assessment))->toBeNull();

    $service->approveStep($step, $this->coUser->id);
    expect($assessment->fresh()->status)->toBe('approved');
});

it('derives a pending result from incomplete data on the form model', function () {
    expect($this->form->evaluateResult([]))->toBe('pending')
        ->and($this->form->evaluateResult(['driving' => true, 'score' => 70]))->toBe('passed')
        ->and($this->form->evaluateResult(['driving' => false, 'score' => 70]))->toBe('failed')
        ->and($this->form->evaluateResult(['driving' => true, 'score' => 59]))->toBe('failed');
});
