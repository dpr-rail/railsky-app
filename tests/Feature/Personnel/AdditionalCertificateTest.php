<?php

use App\Models\User;
use App\Models\Tenant;
use App\Models\Employee;
use App\Models\OperationalDivision;
use App\Models\AdditionalCertificate;
use App\Models\DrivingLicense;
use App\Models\CompetencyType;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);

    // Create operational division
    $this->division = OperationalDivision::create([
        'name' => 'Headquarters',
        'code' => 'HQ',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);

    // Create employee (train driver)
    $this->employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'Max',
        'last_name' => 'Mustermann',
    ]);
});

it('additional certificate can be created for employee', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-001',
        'issue_date' => now(),
        'expiry_date' => now()->addYears(5),
        'issuing_authority' => 'DB Netz AG',
        'status' => 'valid',
    ]);

    expect($certificate)->toBeInstanceOf(AdditionalCertificate::class)
        ->and($certificate->employee_id)->toBe($this->employee->id)
        ->and($certificate->certificate_number)->toBe('AC-2025-001')
        ->and($certificate->status)->toBe('valid');
});

it('additional certificate has class A authorization', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-002',
        'issue_date' => now(),
        'has_class_a' => true,
        'class_b_type' => null,
        'status' => 'valid',
    ]);

    expect($certificate->has_class_a)->toBeTrue()
        ->and($certificate->class_b_type)->toBeNull();
});

it('additional certificate has class B authorization', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-003',
        'issue_date' => now(),
        'has_class_a' => false,
        'class_b_type' => 'B',
        'status' => 'valid',
    ]);

    expect($certificate->has_class_a)->toBeFalse()
        ->and($certificate->class_b_type)->toBe('B');
});

it('additional certificate has class B1 authorization', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-004',
        'issue_date' => now(),
        'has_class_a' => false,
        'class_b_type' => 'B1',
        'status' => 'valid',
    ]);

    expect($certificate->class_b_type)->toBe('B1');
});

it('additional certificate has class B2 authorization', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-005',
        'issue_date' => now(),
        'has_class_a' => false,
        'class_b_type' => 'B2',
        'status' => 'valid',
    ]);

    expect($certificate->class_b_type)->toBe('B2');
});

it('additional certificate can have language skills', function () {
    $languageSkills = [
        ['language' => 'DE', 'level' => 'C1'],
        ['language' => 'EN', 'level' => 'B2'],
        ['language' => 'FR', 'level' => 'A2'],
    ];

    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-006',
        'issue_date' => now(),
        'language_skills' => $languageSkills,
        'status' => 'valid',
    ]);

    expect($certificate->language_skills)->toBeArray()
        ->and($certificate->language_skills)->toHaveCount(3)
        ->and($certificate->language_skills[0]['language'])->toBe('DE')
        ->and($certificate->language_skills[0]['level'])->toBe('C1');
});

it('additional certificate can have additional information', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-007',
        'issue_date' => now(),
        'additional_information' => 'Authorized for ICE trains only',
        'status' => 'valid',
    ]);

    expect($certificate->additional_information)->toBe('Authorized for ICE trains only');
});

it('additional certificate can have restrictions', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-008',
        'issue_date' => now(),
        'restrictions' => 'Not valid for night shifts',
        'status' => 'valid',
    ]);

    expect($certificate->restrictions)->toBe('Not valid for night shifts');
});

it('additional certificate can expire', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-009',
        'issue_date' => now()->subYears(5),
        'expiry_date' => now()->subDay(),
        'status' => 'expired',
    ]);

    expect($certificate->status)->toBe('expired')
        ->and($certificate->expiry_date->isPast())->toBeTrue();
});

it('additional certificate status can be suspended', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-010',
        'issue_date' => now(),
        'status' => 'suspended',
        'notes' => 'Pending investigation',
    ]);

    expect($certificate->status)->toBe('suspended')
        ->and($certificate->notes)->toBe('Pending investigation');
});

it('additional certificate can be revoked', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-011',
        'issue_date' => now(),
        'status' => 'revoked',
        'notes' => 'Revoked: Safety violation',
    ]);

    expect($certificate->status)->toBe('revoked')
        ->and($certificate->notes)->toContain('Revoked');
});

it('additional certificate belongs to employee', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-012',
        'issue_date' => now(),
        'status' => 'valid',
    ]);

    $certificate->load('employee');

    expect($certificate->employee)->toBeInstanceOf(Employee::class)
        ->and($certificate->employee->id)->toBe($this->employee->id)
        ->and($certificate->employee->first_name)->toBe('Max');
});

it('employee can have multiple additional certificates', function () {
    // First certificate - valid
    AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-013',
        'issue_date' => now(),
        'has_class_a' => true,
        'status' => 'valid',
    ]);

    // Second certificate - expired (only one valid certificate allowed per employee)
    AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-014',
        'issue_date' => now()->subYears(5),
        'class_b_type' => 'B1',
        'status' => 'expired',
    ]);

    $certificates = $this->employee->additionalCertificates;

    expect($certificates)->toHaveCount(2);
});

it('certificate displays classes correctly', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-015',
        'issue_date' => now(),
        'expiry_date' => now()->addYears(5),
        'has_class_a' => true,
        'class_b_type' => 'B1',
        'language_skills' => [
            ['language' => 'DE', 'level' => 'C1'],
            ['language' => 'EN', 'level' => 'B2'],
        ],
        'additional_information' => 'Test info',
        'restrictions' => 'Test restrictions',
        'issuing_authority' => 'DB Netz AG',
        'status' => 'valid',
    ]);

    // Test computed attributes
    expect($certificate->classes_display)->toContain('Klasse A')
        ->and($certificate->classes_display)->toContain('Klasse B1')
        ->and($certificate->formatted_language_skills)->toContain('Deutsch')
        ->and($certificate->formatted_language_skills)->toContain('C1');
});

it('certificate status transitions work correctly', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-016',
        'issue_date' => now(),
        'expiry_date' => now()->addDays(15), // Expiring soon
        'status' => 'valid',
    ]);

    // Test is_expiring computed attribute
    expect($certificate->is_expiring)->toBeTrue();

    // Test marking as expiring
    $certificate->markAsExpiring();
    expect($certificate->status)->toBe('expiring');

    // Test marking as expired
    $certificate->markAsExpired();
    expect($certificate->status)->toBe('expired');
    expect($certificate->is_valid)->toBeFalse();
});

it('certificate can be renewed', function () {
    $certificate = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-017',
        'issue_date' => now()->subYears(5),
        'expiry_date' => now()->subDay(),
        'status' => 'expired',
    ]);

    expect($certificate->status)->toBe('expired');

    // Renew the certificate
    $newExpiryDate = now()->addYears(5);
    $certificate->renew($newExpiryDate);

    $certificate->refresh();
    expect($certificate->status)->toBe('valid')
        ->and($certificate->expiry_date->format('Y-m-d'))->toBe($newExpiryDate->format('Y-m-d'))
        ->and($certificate->is_valid)->toBeTrue();
});

it('only one valid certificate per employee allowed', function () {
    // Create first valid certificate
    $certificate1 = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-018',
        'issue_date' => now(),
        'expiry_date' => now()->addYears(5),
        'status' => 'valid',
    ]);

    expect($certificate1->status)->toBe('valid');

    // Try to create second valid certificate - should fail due to unique constraint
    $exceptionThrown = false;
    try {
        \DB::beginTransaction();
        AdditionalCertificate::create([
            'employee_id' => $this->employee->id,
            'certificate_number' => 'AC-2025-019',
            'issue_date' => now(),
            'expiry_date' => now()->addYears(5),
            'status' => 'valid',
        ]);
        \DB::commit();
    } catch (\Illuminate\Database\QueryException $e) {
        \DB::rollBack();
        $exceptionThrown = true;
        // Expected exception - verify it's a unique constraint violation
        expect($e->getMessage())->toContain('unique_valid_certificate_per_employee');
    }

    expect($exceptionThrown)->toBeTrue('Expected unique constraint violation');

    // Can create non-valid certificates alongside valid ones
    $certificate2 = AdditionalCertificate::create([
        'employee_id' => $this->employee->id,
        'certificate_number' => 'AC-2025-020',
        'issue_date' => now()->subYears(5),
        'status' => 'expired',
    ]);

    expect($certificate2->status)->toBe('expired');
    expect($this->employee->additionalCertificates()->count())->toBe(2);
});
