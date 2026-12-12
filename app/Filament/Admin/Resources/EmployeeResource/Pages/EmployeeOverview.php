<?php

namespace App\Filament\Admin\Resources\EmployeeResource\Pages;

use App\Filament\Admin\Resources\AdditionalCertificateResource;
use App\Filament\Admin\Resources\AuthorityReportResource;
use App\Filament\Admin\Resources\DrivingLicenseResource;
use App\Filament\Admin\Resources\EmployeeActionPlanResource;
use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use App\Filament\Admin\Resources\EmployeeResource;
use App\Filament\Admin\Resources\EmployeeSuspensionResource;
use App\Filament\Admin\Resources\MedicalExaminationResource;
use App\Filament\Admin\Resources\QualificationResource;
use App\Filament\Admin\Resources\SecurityEventResource;
use App\Filament\Concerns\HasAuthorityReportQuickActions;
use App\Models\AdditionalCertificate;
use App\Models\AuthorityReport;
use App\Models\AuthorityReportSetting;
use App\Models\DrivingLicense;
use App\Models\EmployeeActionPlan;
use App\Models\EmployeeFunctionAssignment;
use App\Models\EmployeeMonitoring;
use App\Models\EmployeeQualification;
use App\Models\EmployeeSuspension;
use App\Models\MedicalExamination;
use App\Models\SecurityEvent;
use App\Models\SecurityEventInvolvedPerson;
use App\Services\AuthorityReportPdfService;
use App\Services\AuthorityReportService;
use Carbon\Carbon;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Support\Collection;

class EmployeeOverview extends ViewRecord
{
    use HasAuthorityReportQuickActions;

    protected static string $resource = EmployeeResource::class;

    protected ?Collection $activeFunctionAssignments = null;

    /**
     * Category key => [Model class, Resource class]. Drives the generic Add/Edit/Delete modal
     * actions below — every category reuses its Resource's existing form() schema instead of
     * duplicating field definitions. SecurityEvent is intentionally excluded: it's edited as a
     * repeater row of a multi-person event on SecurityEventResource, which doesn't reduce to a
     * single-employee record the way the others do — its section stays read-only.
     */
    protected const CATEGORY_RESOURCES = [
        'qualification' => [EmployeeQualification::class, QualificationResource::class],
        'medical_examination' => [MedicalExamination::class, MedicalExaminationResource::class],
        'monitoring' => [EmployeeMonitoring::class, EmployeeMonitoringResource::class],
        'driving_license' => [DrivingLicense::class, DrivingLicenseResource::class],
        'additional_certificate' => [AdditionalCertificate::class, AdditionalCertificateResource::class],
        'authority_report' => [AuthorityReport::class, AuthorityReportResource::class],
        'suspension' => [EmployeeSuspension::class, EmployeeSuspensionResource::class],
        'action_plan' => [EmployeeActionPlan::class, EmployeeActionPlanResource::class],
    ];

    /** Categories that carry an employee_function_assignment_id column (see recent migration). */
    protected const CATEGORY_HAS_FUNCTION_ASSIGNMENT = ['suspension', 'action_plan', 'authority_report'];

    /**
     * category => [form field name => actual DB column]. EmployeeQualification::qualificationType()
     * is a legacy-renamed BelongsTo pointing at 'competency_type_id', but QualificationResource's
     * form still names the Select 'qualification_type_id' (matching the relation name, which is
     * how every other category's relationship Select happens to also match its real column — this
     * is the one place it doesn't). A plain Select's selected value is dehydrated as a raw scalar
     * under its own field name and mass-assigned directly — Filament's per-component
     * saveRelationships() only exists for multi-valued relationships (Repeater/CheckboxList/
     * TableSelect), not a single BelongsTo Select — so create()/update() below need this mapped
     * both ways, and fillForm() needs the reverse when opening "Bearbeiten".
     */
    protected const FORM_FIELD_COLUMN_OVERRIDES = [
        'qualification' => ['qualification_type_id' => 'competency_type_id'],
    ];

    protected function mapFormDataToColumns(string $category, array $data): array
    {
        foreach (self::FORM_FIELD_COLUMN_OVERRIDES[$category] ?? [] as $field => $column) {
            if (array_key_exists($field, $data)) {
                $data[$column] = $data[$field];
                unset($data[$field]);
            }
        }

        return $data;
    }

    protected function mapColumnsToFormData(string $category, array $data): array
    {
        foreach (self::FORM_FIELD_COLUMN_OVERRIDES[$category] ?? [] as $field => $column) {
            if (array_key_exists($column, $data)) {
                $data[$field] = $data[$column];
            }
        }

        return $data;
    }

    // Filament's page shell falls back to Width::SevenExtraLarge (~1280px) when a page doesn't set
    // its own — too narrow for this page's tables/vertical function sub-menu layout.
    protected \Filament\Support\Enums\Width|string|null $maxContentWidth = Width::Full;

    protected const STATUS_PALETTE = [
        'ok' => ['bg' => 'rgb(220 252 231)', 'color' => 'rgb(22 101 52)', 'border' => 'rgb(134 239 172)'],
        'pending' => ['bg' => 'rgb(219 234 254)', 'color' => 'rgb(30 64 175)', 'border' => 'rgb(147 197 253)'],
        'warning' => ['bg' => 'rgb(255 251 235)', 'color' => 'rgb(146 64 14)', 'border' => 'rgb(251 191 36)'],
        'expired' => ['bg' => 'rgb(254 226 226)', 'color' => 'rgb(153 27 27)', 'border' => 'rgb(252 165 165)'],
        'missing' => ['bg' => 'rgb(243 244 246)', 'color' => 'rgb(55 65 81)', 'border' => 'rgb(209 213 219)'],
        'blocked' => ['bg' => 'rgb(254 226 226)', 'color' => 'rgb(127 29 29)', 'border' => 'rgb(220 38 38)'],
    ];

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Action::make('back')
                ->label(t('railsky.actions.back'))
                ->icon('heroicon-o-arrow-left')
                ->url(fn () => static::getResource()::getUrl('index'))
                ->color('gray'),
        ];
    }

    public function getTitle(): string
    {
        return __('railsky.pages.employee_overview').': '.$this->record->full_name;
    }

    public function infolist(Schema $schema): Schema
    {
        $tabs = [
            Tab::make('Info')
                ->label(t('railsky.tabs.employee.info_short'))
                ->icon('heroicon-o-user')
                ->schema([
                    View::make('filament.employee.details-table'),
                ]),

            Tab::make('Status')
                ->label(t('railsky.tabs.employee.status_short'))
                ->icon('heroicon-o-shield-check')
                ->schema([
                    View::make('filament.employee.status-overview')
                        ->viewData($this->getStatusOverviewData()),
                ]),
        ];

        foreach ($this->getActiveFunctionAssignments() as $assignment) {
            $data = $this->getFunctionTabData($assignment);

            $tabs[] = Tab::make('function_'.$assignment->id)
                ->label($assignment->employeeFunction->display_name)
                ->icon('heroicon-o-briefcase')
                ->schema([
                    View::make('filament.employee.function-header')->viewData($data),
                    Tabs::make('function_'.$assignment->id.'_sections')
                        ->vertical()
                        ->tabs($this->buildFunctionSectionTabs($data)),
                ]);
        }

        $tabs[] = Tab::make('General')
            ->label(t('railsky.tabs.employee.general_short'))
            ->icon('heroicon-o-squares-2x2')
            ->schema([
                View::make('filament.employee.general-tab')
                    ->viewData($this->getGeneralTabData()),
            ]);

        return $schema
            ->schema([
                Tabs::make('employee_tabs')
                    ->tabs($tabs)
                    ->persistTabInQueryString()
                    ->columnSpanFull(),
            ]);
    }

    /**
     * The employee's currently active function assignments (cached per request — used by
     * multiple tab-data builders below).
     */
    protected function getActiveFunctionAssignments(): Collection
    {
        if ($this->activeFunctionAssignments === null) {
            $this->activeFunctionAssignments = $this->record->functionAssignments()
                ->active()
                ->with('employeeFunction')
                ->get();
        }

        return $this->activeFunctionAssignments;
    }

    /**
     * All data needed to render one function tab: the assignment itself plus every category
     * relevant to this function, filtered to records whose type applies to this function (or is
     * unrestricted) — see App\Models\Concerns\HasFunctionRequirement.
     */
    protected function getFunctionTabData(EmployeeFunctionAssignment $assignment): array
    {
        $employee = $this->record;
        $function = $assignment->employeeFunction;
        $functionId = $function->id;

        $qualifications = $function->requires_qualifications
            ? $employee->qualifications()->with('qualificationType')->get()
                ->filter(fn ($q) => $q->qualificationType?->appliesToFunction($functionId))
                ->values()
            : collect();

        $medicalExaminations = $function->requires_medical_exam
            ? $employee->medicalExaminations()->with('medicalExaminationType')->get()
                ->filter(fn ($m) => $m->medicalExaminationType?->appliesToFunction($functionId))
                ->values()
            : collect();

        $monitorings = $function->requires_monitoring
            ? $employee->monitorings()->with('monitoringCycle')->get()
                ->filter(fn ($m) => $m->monitoringCycle?->appliesToFunction($functionId))
                ->values()
            : collect();

        $drivingLicenses = $function->is_driver_function ? $employee->drivingLicenses()->get() : collect();
        $additionalCertificates = $function->is_driver_function ? $employee->additionalCertificates()->get() : collect();
        $authorityReports = $function->is_driver_function
            ? $employee->authorityReports()->where('employee_function_assignment_id', $assignment->id)->get()
            : collect();

        $suspensions = $employee->suspensions()
            ->where('employee_function_assignment_id', $assignment->id)
            ->with('suspensionReason')
            ->get();

        $securityEvents = $employee->securityEvents()
            ->wherePivot('employee_function_assignment_id', $assignment->id)
            ->get();

        $actionPlans = $employee->actionPlans()
            ->where('employee_function_assignment_id', $assignment->id)
            ->get();

        return compact(
            'employee', 'assignment', 'function', 'qualifications', 'medicalExaminations',
            'monitorings', 'drivingLicenses', 'additionalCertificates', 'authorityReports',
            'suspensions', 'securityEvents', 'actionPlans'
        );
    }

    /**
     * Builds the vertical sub-menu of category tabs shown inside one function tab — one entry
     * per section that's actually relevant to this function (mirrors the previous
     * `requires_*`-gated sections), each carrying a count + status-colored badge so problems are
     * visible before a section is even opened.
     */
    protected function buildFunctionSectionTabs(array $data): array
    {
        $function = $data['function'];
        $sections = [];

        if ($function->requires_qualifications) {
            $sections[] = $this->buildCategorySectionTab('qualification', $data['qualifications'], $data);
        }

        if ($function->requires_medical_exam) {
            $sections[] = $this->buildCategorySectionTab('medical_examination', $data['medicalExaminations'], $data);
        }

        if ($function->requires_monitoring) {
            $sections[] = $this->buildCategorySectionTab('monitoring', $data['monitorings'], $data);
        }

        if ($function->is_driver_function) {
            $sections[] = $this->buildCategorySectionTab('driving_license', $data['drivingLicenses'], $data);
            $sections[] = $this->buildCategorySectionTab('additional_certificate', $data['additionalCertificates'], $data);
            $sections[] = $this->buildCategorySectionTab('authority_report', $data['authorityReports'], $data);
        }

        // Suspensions/action plans can apply to any function, not just those with requires_* flags.
        $sections[] = $this->buildCategorySectionTab('suspension', $data['suspensions'], $data);
        $sections[] = $this->buildCategorySectionTab('action_plan', $data['actionPlans'], $data);

        // Always shown (like suspension/action_plan) — not just when non-empty — so "Hinzufügen"
        // (a redirect to SecurityEventResource, pre-filled with this employee+function) is reachable
        // even before any event has been recorded for this function.
        $sections[] = $this->buildSecurityEventsSectionTab($data['securityEvents'], $data['employee']->id, $data['assignment']->id);

        return $sections;
    }

    protected function buildCategorySectionTab(string $category, Collection $items, array $context): Tab
    {
        $statuses = $items->map(fn ($item) => $this->categoryItemStatus($category, $item));
        $worst = $this->worstStatus($statuses);

        return Tab::make($category)
            ->label($this->categoryLabel($category))
            ->badge((string) $items->count())
            ->badgeColor($this->statusToBadgeColor($worst))
            ->schema([
                View::make('filament.employee.partials.simple-table')->viewData([
                    'category' => $category,
                    'title' => $this->categoryLabel($category),
                    'items' => $items,
                    'columns' => $this->categoryColumns($category),
                    'statusResolver' => fn ($item) => $this->categoryItemStatus($category, $item),
                    'emptyMessage' => t('railsky.messages.no_entries_yet'),
                    'employeeId' => $context['employee']->id,
                    'functionAssignmentId' => $context['assignment']->id,
                ]),
            ]);
    }

    protected function buildSecurityEventsSectionTab(Collection $securityEvents, int $employeeId, ?int $functionAssignmentId): Tab
    {
        return Tab::make('security_event')
            ->label(t('railsky.tabs.employee.security_events'))
            ->badge((string) $securityEvents->count())
            ->schema([
                View::make('filament.employee.partials.simple-table')->viewData([
                    'category' => 'security_event',
                    'title' => t('railsky.tabs.employee.security_events'),
                    'items' => $securityEvents,
                    'columns' => $this->categoryColumns('security_event'),
                    'statusResolver' => null,
                    'emptyMessage' => t('railsky.messages.no_entries_yet'),
                    // Not a generic modal category (SecurityEventResource's form is a multi-person
                    // repeater that doesn't reduce to a single employee record) — the partial
                    // special-cases 'security_event' with its own redirect-based Add/Edit + a
                    // "remove this employee's involvement" action instead.
                    'readonly' => false,
                    'employeeId' => $employeeId,
                    'functionAssignmentId' => $functionAssignmentId,
                ]),
            ]);
    }

    /**
     * Language skills (never function-scoped — no type table exists for them) plus every record
     * that either has no function assignment at all, or whose function assignment / type no
     * longer matches any of the employee's currently active functions (keeps legacy/orphaned
     * records visible instead of silently hiding them).
     */
    protected function getGeneralTabData(): array
    {
        $employee = $this->record;
        $activeFunctionIds = $this->getActiveFunctionAssignments()
            ->pluck('employee_function_id')
            ->unique();
        $activeAssignmentIds = $this->getActiveFunctionAssignments()->pluck('id');

        $languageSkills = $employee->languageSkills()->get();

        $orphanMatcher = fn ($typeApplies) => ! $activeFunctionIds->contains(fn ($fid) => $typeApplies((int) $fid));

        $qualifications = $employee->qualifications()->with('qualificationType')->get()
            ->filter(fn ($q) => $orphanMatcher(fn ($fid) => $q->qualificationType?->appliesToFunction($fid)))
            ->values();

        $medicalExaminations = $employee->medicalExaminations()->with('medicalExaminationType')->get()
            ->filter(fn ($m) => $orphanMatcher(fn ($fid) => $m->medicalExaminationType?->appliesToFunction($fid)))
            ->values();

        $monitorings = $employee->monitorings()->with('monitoringCycle')->get()
            ->filter(fn ($m) => $orphanMatcher(fn ($fid) => $m->monitoringCycle?->appliesToFunction($fid)))
            ->values();

        $isOrphanedAssignment = fn (?int $id) => $id === null || ! $activeAssignmentIds->contains($id);

        $suspensions = $employee->suspensions()->with('suspensionReason')->get()
            ->filter(fn ($s) => $isOrphanedAssignment($s->employee_function_assignment_id))
            ->values();

        $securityEvents = $employee->securityEvents()->get()
            ->filter(fn ($e) => $isOrphanedAssignment($e->pivot->employee_function_assignment_id))
            ->values();

        $actionPlans = $employee->actionPlans()->get()
            ->filter(fn ($p) => $isOrphanedAssignment($p->employee_function_assignment_id))
            ->values();

        $hasNoActiveFunction = $this->getActiveFunctionAssignments()->isEmpty();

        return [
            'employee' => $employee,
            'languageSkills' => $languageSkills,
            'hasNoActiveFunction' => $hasNoActiveFunction,
            'employeeId' => $employee->id,
            'functionAssignmentId' => null,
            'sections' => [
                'qualification' => $qualifications,
                'medical_examination' => $medicalExaminations,
                'monitoring' => $monitorings,
                'suspension' => $suspensions,
                'action_plan' => $actionPlans,
            ],
            'securityEvents' => $securityEvents,
            'categoryColumns' => fn (string $category) => $this->categoryColumns($category),
            'categoryLabel' => fn (string $category) => $this->categoryLabel($category),
            'categoryStatus' => fn (string $category, $item) => $this->categoryItemStatus($category, $item),
        ];
    }

    /**
     * Compliance/status dashboard: a global banner for employee-wide active suspensions, plus one
     * status card per active function summarizing medical/monitoring/qualification/driver-cert
     * expiry state as a traffic-light ('ok'/'warning'/'expired'/'missing') — purely computed from
     * existing fields, no additional persistence.
     */
    protected function getStatusOverviewData(): array
    {
        $employee = $this->record;

        $globalSuspension = $employee->suspensions()
            ->whereNull('employee_function_assignment_id')
            ->where('status', 'active')
            ->with('suspensionReason')
            ->first();

        $functionCards = $this->getActiveFunctionAssignments()->map(function ($assignment) use ($employee) {
            $function = $assignment->employeeFunction;
            $functionId = $function->id;

            $functionSuspension = $employee->suspensions()
                ->where('employee_function_assignment_id', $assignment->id)
                ->where('status', 'active')
                ->with('suspensionReason')
                ->first();

            $checks = [];

            if ($function->requires_medical_exam) {
                $latest = $employee->medicalExaminations()->with('medicalExaminationType')->get()
                    ->filter(fn ($m) => $m->medicalExaminationType?->appliesToFunction($functionId))
                    ->sortByDesc('next_examination_date')->first();

                $checks[] = $this->buildDateCheck(
                    'medical',
                    $latest,
                    $latest?->next_examination_date,
                    $latest?->medicalExaminationType?->renewal_reminder_days ?? 30,
                    category: 'medical_examination',
                );
            }

            if ($function->requires_monitoring) {
                $latest = $employee->monitorings()->with('monitoringCycle')->get()
                    ->filter(fn ($m) => $m->monitoringCycle?->appliesToFunction($functionId))
                    ->sortByDesc('end_date')->first();

                $checks[] = $this->buildDateCheck(
                    'monitoring',
                    $latest,
                    $latest?->end_date,
                    $latest?->monitoringCycle?->notification_days_before ?? 30,
                    category: 'monitoring',
                );
            }

            if ($function->requires_qualifications) {
                $qualifications = $employee->qualifications()->with('qualificationType')->get()
                    ->filter(fn ($q) => $q->qualificationType?->appliesToFunction($functionId));

                $checks[] = [
                    'type' => 'qualifications',
                    'count' => $qualifications->count(),
                    'status' => $qualifications->isEmpty()
                        ? 'missing'
                        : $this->worstStatus($qualifications->map(fn ($q) => $this->categoryItemStatus('qualification', $q))),
                ];
            }

            if ($function->is_driver_function) {
                $license = $employee->drivingLicenses()->orderByDesc('expiry_date')->first();
                $checks[] = $this->buildDateCheck('driving_license', $license, $license?->expiry_date, 30, category: 'driving_license');

                $certificate = $employee->additionalCertificates()->orderByDesc('expiry_date')->first();
                $checks[] = $this->buildDateCheck('additional_certificate', $certificate, $certificate?->expiry_date, 30, category: 'additional_certificate');
            }

            $overallStatus = $functionSuspension
                ? 'blocked'
                : $this->worstStatus(collect($checks)->pluck('status'));

            return [
                'assignment' => $assignment,
                'function' => $function,
                'suspension' => $functionSuspension,
                'checks' => $checks,
                'overall_status' => $overallStatus,
            ];
        });

        return compact('employee', 'globalSuspension', 'functionCards');
    }

    /**
     * @param  mixed  $record  the underlying record (e.g. MedicalExamination) — null is the only
     *                         thing that means "missing" here (no record at all); once a record
     *                         exists, its status is delegated to categoryItemStatus() so the
     *                         aggregate Status tab and the per-row badges never disagree.
     */
    protected function buildDateCheck(string $type, mixed $record, ?Carbon $date, int $warningDays, ?string $category = null): array
    {
        return [
            'type' => $type,
            'date' => $date,
            'status' => $record === null
                ? 'missing'
                : ($category ? $this->categoryItemStatus($category, $record) : $this->dateStatus($date, $warningDays)),
        ];
    }

    protected function dateStatus(?Carbon $date, int $warningDays): string
    {
        if (! $date) {
            return 'missing';
        }

        if ($date->isPast()) {
            return 'expired';
        }

        if ($date->lte(now()->addDays($warningDays))) {
            return 'warning';
        }

        return 'ok';
    }

    protected function worstStatus(iterable $statuses): string
    {
        $severity = ['ok' => 1, 'pending' => 2, 'warning' => 3, 'missing' => 4, 'expired' => 5, 'blocked' => 6];

        return collect($statuses)
            ->sortByDesc(fn ($status) => $severity[$status] ?? 0)
            ->first() ?? 'ok';
    }

    protected function statusToBadgeColor(string $status): string
    {
        return match ($status) {
            'ok' => 'success',
            'pending' => 'info',
            'warning' => 'warning',
            'expired', 'blocked' => 'danger',
            'missing' => 'gray',
            default => 'gray',
        };
    }

    /**
     * Per-item traffic-light status for a category, reusing the same dateStatus() logic that
     * already powers the Status tab — never duplicated, always the same thresholds/verdicts.
     */
    protected function categoryItemStatus(string $category, $item): string
    {
        return match ($category) {
            // qualification/driving_license/additional_certificate all carry their own explicit
            // status field alongside expiry_date — a suspended/revoked/expired verdict there must
            // win over the date, and a *missing* expiry_date on an existing, otherwise-valid
            // record means "doesn't expire", not "Fehlt" (see recordStatusWithDateFallback()).
            'qualification' => $this->recordStatusWithDateFallback(
                status: $item->status,
                blockedStatuses: ['suspended', 'revoked'],
                expiredStatuses: ['expired'],
                date: $item->expiry_date,
                warningDays: 30,
            ),
            'medical_examination' => $this->medicalExaminationStatus($item),
            'monitoring' => $this->monitoringStatus($item),
            'driving_license' => $this->recordStatusWithDateFallback(
                status: $item->status,
                blockedStatuses: ['suspended', 'revoked'],
                expiredStatuses: ['expired'],
                date: $item->expiry_date,
                warningDays: 30,
            ),
            'additional_certificate' => $this->recordStatusWithDateFallback(
                status: $item->status,
                blockedStatuses: ['suspended', 'revoked'],
                expiredStatuses: ['expired'],
                date: $item->expiry_date,
                warningDays: 30,
                pendingStatuses: ['in_progress'],
            ),
            'suspension' => $item->status === 'active' ? 'blocked' : 'ok',
            'action_plan' => $this->actionPlanStatus($item),
            'authority_report' => $this->authorityReportStatus($item),
            default => 'ok',
        };
    }

    /**
     * @param  string[]  $blockedStatuses
     * @param  string[]  $expiredStatuses
     * @param  string[]  $pendingStatuses  e.g. AdditionalCertificate's 'in_progress' — not yet
     *                                     issued, so neither "ok" nor an alarming "expired".
     */
    protected function recordStatusWithDateFallback(
        ?string $status,
        array $blockedStatuses,
        array $expiredStatuses,
        ?Carbon $date,
        int $warningDays,
        array $pendingStatuses = [],
    ): string {
        if (in_array($status, $blockedStatuses, true)) {
            return 'blocked';
        }

        if (in_array($status, $expiredStatuses, true)) {
            return 'expired';
        }

        if (in_array($status, $pendingStatuses, true)) {
            return 'pending';
        }

        $dateStatus = $this->dateStatus($date, $warningDays);

        // dateStatus() returns 'missing' for a null date, which is correct for the aggregate
        // Status-tab check (there it means "no record exists at all" — see buildDateCheck()). Here
        // the record already exists, so a null date just means "doesn't expire" — not a gap.
        return $dateStatus === 'missing' ? 'ok' : $dateStatus;
    }

    protected function medicalExaminationStatus(MedicalExamination $exam): string
    {
        if ($exam->result === 'unfit') {
            return 'blocked';
        }

        if ($exam->result === 'temporarily_unfit') {
            return 'warning';
        }

        $dateStatus = $this->dateStatus($exam->next_examination_date, $exam->medicalExaminationType?->renewal_reminder_days ?? 30);

        return $dateStatus === 'missing' ? 'ok' : $dateStatus;
    }

    protected function monitoringStatus(EmployeeMonitoring $monitoring): string
    {
        if (in_array($monitoring->status, ['completed', 'cancelled'], true)) {
            return 'ok';
        }

        $dateStatus = $this->dateStatus($monitoring->end_date, $monitoring->monitoringCycle?->notification_days_before ?? 30);

        return $dateStatus === 'missing' ? 'ok' : $dateStatus;
    }

    protected function actionPlanStatus(EmployeeActionPlan $plan): string
    {
        if ($plan->status === EmployeeActionPlan::STATUS_COMPLETED) {
            return 'ok';
        }

        if ($plan->deadline && $plan->deadline->isPast()) {
            return 'expired';
        }

        return 'warning';
    }

    protected function authorityReportStatus(AuthorityReport $report): string
    {
        if ($report->status === AuthorityReport::STATUS_FAILED) {
            return 'expired';
        }

        // 'warning' is labeled "Läuft bald ab" everywhere else (date-based, near-expiry) — wrong
        // wording for "not sent to the authority yet", including STATUS_QUEUED: sending happens
        // via a queued job, so a report can sit in this state for a while if no worker is running,
        // without that meaning anything is actually about to expire.
        if (in_array($report->status, [
            AuthorityReport::STATUS_DRAFT,
            AuthorityReport::STATUS_PENDING_REVIEW,
            AuthorityReport::STATUS_QUEUED,
        ], true)) {
            return 'pending';
        }

        return 'ok';
    }

    /**
     * The Resource class backing a category, or null for the read-only 'security_event'
     * exception. Public so the Blade partials can check the same canCreate()/canEdit()/
     * canDelete() gates (HasModuleAccess) that the modal actions below enforce, and hide
     * controls a user isn't allowed to use instead of just letting them fail silently.
     */
    public static function categoryResourceClass(string $category): ?string
    {
        return self::CATEGORY_RESOURCES[$category][1] ?? null;
    }

    protected function categoryLabel(string $category): string
    {
        return match ($category) {
            'qualification' => t('railsky.tabs.employee.qualifications'),
            'medical_examination' => t('railsky.tabs.employee.medical_examinations'),
            'monitoring' => t('railsky.tabs.employee.monitorings'),
            'driving_license' => t('railsky.tabs.employee.driving_licenses'),
            'additional_certificate' => t('railsky.tabs.employee.additional_certificates'),
            'authority_report' => t('onboarding.sections.authority_notification.title'),
            'suspension' => t('railsky.tabs.employee.suspensions'),
            'action_plan' => t('railsky.tabs.employee.action_plans'),
            'security_event' => t('railsky.tabs.employee.security_events'),
            default => $category,
        };
    }

    /**
     * Column definitions shared by the function-tab sub-menu sections and the general tab, so
     * both render each category identically. label => fn ($item) => cell content.
     */
    protected function categoryColumns(string $category): array
    {
        return match ($category) {
            'qualification' => [
                t('railsky.labels.qualification_type') => fn ($q) => $q->qualificationType?->display_name ?? t('railsky.labels.not_available'),
                t('railsky.labels.issue_date') => fn ($q) => $q->issue_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
                t('railsky.labels.expiry_date') => fn ($q) => $q->expiry_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
            ],
            'medical_examination' => [
                t('railsky.labels.examination_type') => fn ($m) => $m->medicalExaminationType?->display_name ?? t('railsky.labels.not_available'),
                t('railsky.labels.examination_date') => fn ($m) => $m->examination_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
                t('railsky.labels.next_due_date') => fn ($m) => $m->next_examination_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
                t('railsky.labels.result') => fn ($m) => $m->result,
            ],
            // None of these repeat their own raw status/status_name field as a column — the
            // simple-table partial already appends one colored, translated "Status" badge column
            // (computed by categoryItemStatus()) whenever a statusResolver is passed, which is
            // always the case for these categories. A second, raw-text "Status" column here would
            // just duplicate/confuse that (e.g. "in_progress" next to a "Läuft bald ab" badge).
            'monitoring' => [
                t('railsky.labels.monitoring_cycle') => fn ($m) => $m->monitoringCycle?->display_name ?? t('railsky.labels.not_available'),
                t('railsky.labels.start_date') => fn ($m) => $m->start_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
                t('railsky.labels.end_date') => fn ($m) => $m->end_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
            ],
            'driving_license' => [
                t('railsky.labels.license_number') => fn ($l) => $l->license_number,
                t('railsky.labels.issued_at') => fn ($l) => $l->issue_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
                t('railsky.labels.expiry_date') => fn ($l) => $l->expiry_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
            ],
            'additional_certificate' => [
                t('railsky.labels.issued_at') => fn ($c) => $c->issue_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
                t('railsky.labels.expiry_date') => fn ($c) => $c->expiry_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
            ],
            'authority_report' => [
                t('railsky.labels.subject') => fn ($r) => $r->subject,
                t('railsky.labels.report_type') => fn ($r) => $r->report_type_name,
                t('railsky.labels.sent_at') => fn ($r) => $r->sent_at?->format('d.m.Y H:i') ?? t('railsky.labels.not_available'),
            ],
            'suspension' => [
                t('railsky.labels.suspension_reason') => fn ($s) => $s->suspensionReason?->display_name ?? t('railsky.labels.not_available'),
                t('railsky.labels.start_date') => fn ($s) => $s->start_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
                t('railsky.labels.end_date') => fn ($s) => $s->end_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
            ],
            'action_plan' => [
                t('railsky.labels.title') => fn ($p) => $p->title,
                t('railsky.labels.deadline') => fn ($p) => $p->deadline?->format('d.m.Y') ?? t('railsky.labels.not_available'),
            ],
            'security_event' => [
                t('railsky.labels.title') => fn ($e) => $e->title,
                t('railsky.labels.occurrence_date') => fn ($e) => $e->occurrence_date?->format('d.m.Y') ?? t('railsky.labels.not_available'),
            ],
            default => [],
        };
    }

    /**
     * Thin wire:click-callable wrappers around mountAction() — keeps the Blade partials free of
     * raw JS object literals and centralizes the argument shape each modal action expects.
     */
    public function openAddRecordModal(string $category, int $employeeId, ?int $functionAssignmentId = null): void
    {
        $this->mountAction('addRecord', [
            'category' => $category,
            'employeeId' => $employeeId,
            'functionAssignmentId' => $functionAssignmentId,
        ]);
    }

    public function openEditRecordModal(string $category, int $recordId): void
    {
        $this->mountAction('editRecord', ['category' => $category, 'recordId' => $recordId]);
    }

    public function openDeleteRecordModal(string $category, int $recordId): void
    {
        $this->mountAction('deleteRecord', ['category' => $category, 'recordId' => $recordId]);
    }

    public function openAuthorityReportQuickAction(string $action, int $recordId): void
    {
        $this->mountAction($action, ['recordId' => $recordId]);
    }

    public function openRemoveSecurityEventInvolvementModal(int $employeeId, int $securityEventId): void
    {
        $this->mountAction('removeSecurityEventInvolvement', [
            'employeeId' => $employeeId,
            'securityEventId' => $securityEventId,
        ]);
    }

    /**
     * SecurityEvent itself stays out of CATEGORY_RESOURCES/the generic modal system — its form is
     * a repeater across every involved person, which doesn't reduce to one employee's record the
     * way the other 8 categories do (see buildSecurityEventsSectionTab()). This only removes this
     * one employee's involvement (the SecurityEventInvolvedPerson pivot row), not the event itself.
     */
    public function removeSecurityEventInvolvementAction(): Action
    {
        return Action::make('removeSecurityEventInvolvement')
            ->label(t('railsky.actions.remove'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->requiresConfirmation()
            ->authorize(fn (array $arguments): bool => SecurityEventResource::canEdit(SecurityEvent::findOrFail($arguments['securityEventId'])))
            ->authorizationNotification()
            ->authorizationMessage(t('railsky.messages.access_denied'))
            ->action(function (array $arguments) {
                SecurityEventInvolvedPerson::where('employee_id', $arguments['employeeId'])
                    ->where('security_event_id', $arguments['securityEventId'])
                    ->delete();

                Notification::make()->success()->title(__('railsky.notifications.deleted'))->send();
            });
    }

    public function addRecordAction(): Action
    {
        return Action::make('addRecord')
            ->label(fn (array $arguments) => t('railsky.actions.add').' — '.$this->categoryLabel($arguments['category']))
            ->modalHeading(fn (array $arguments) => t('railsky.actions.add').' — '.$this->categoryLabel($arguments['category']))
            // Filament's default submit label for a custom Action's modal is "Absenden" ("submit",
            // implying the action itself sends/transmits something) — wrong here, this only saves
            // a record. That's a source of real confusion for authority_report specifically, where
            // *actually* sending the report to the authority is a separate, later step.
            ->modalSubmitActionLabel(t('railsky.actions.save'))
            // Mirrors the underlying Resource's own canCreate() (HasModuleAccess: module/feature
            // switch + Spatie "create_{code}" permission) — the modal reuses that Resource's
            // form(), so it must also be gated by the exact same rule set.
            ->authorize(fn (array $arguments): bool => self::CATEGORY_RESOURCES[$arguments['category']][1]::canCreate())
            ->authorizationNotification()
            ->authorizationMessage(t('railsky.messages.access_denied'))
            // Tells relationship-based Select fields (e.g. employee_id) which model they're
            // building a form for — without this they'd resolve relationships against the
            // page's own bound Employee record instead of the target category's model. There's
            // no record yet (new entry), so ->model() rather than ->record().
            ->model(fn (array $arguments) => self::CATEGORY_RESOURCES[$arguments['category']][0])
            ->schema(fn (Schema $schema, array $arguments) => self::CATEGORY_RESOURCES[$arguments['category']][1]::form($schema)->getComponents())
            ->fillForm(function (array $arguments) {
                $data = ['employee_id' => $arguments['employeeId']];

                if (
                    ! empty($arguments['functionAssignmentId'])
                    && in_array($arguments['category'], self::CATEGORY_HAS_FUNCTION_ASSIGNMENT, true)
                ) {
                    $data['employee_function_assignment_id'] = $arguments['functionAssignmentId'];
                }

                if ($arguments['category'] === 'authority_report') {
                    $data['report_type'] = AuthorityReport::TYPE_EMPLOYMENT_START;
                    // fillForm() sets initial state directly, bypassing the form's own
                    // afterStateUpdated() reactivity — compose the subject up front here too, so
                    // the modal doesn't open with a blank required field.
                    $data['subject'] = app(AuthorityReportService::class)
                        ->generateSubject($data['report_type'], $this->record);
                }

                if ($arguments['category'] === 'suspension') {
                    // Filament only hydrates a form's own component-level ->default() values when
                    // Schema::fill() receives null — any non-null $state array (like this one, even
                    // though it only sets employee_id) silently disables every default in the whole
                    // reused schema. Restate the two the admin would otherwise get for free here.
                    $data['start_date'] = now()->format('Y-m-d');
                    $data['suspended_by_employee_id'] = auth()->user()?->employee_id;
                }

                return $data;
            })
            ->action(function (array $data, array $arguments) {
                [$modelClass] = self::CATEGORY_RESOURCES[$arguments['category']];
                $data = $this->applyCreateOnlyFields($arguments['category'], $data);
                $modelClass::create($this->mapFormDataToColumns($arguments['category'], $data));

                Notification::make()->success()->title(__('railsky.notifications.saved'))->send();
            });
    }

    /**
     * Replicates each category's Create page mutateFormDataBeforeCreate() hook — fields the
     * standalone Resource sets server-side with no corresponding form component (so fillForm()
     * can't pre-populate them; they only exist in the final create() payload). Needed because the
     * generic addRecordAction() above reuses each Resource's form() schema directly and skips its
     * own CreateRecord page entirely.
     */
    protected function applyCreateOnlyFields(string $category, array $data): array
    {
        switch ($category) {
            case 'additional_certificate':
                // CreateAdditionalCertificate::mutateFormDataBeforeCreate() — the form only shows
                // a read-only status Placeholder ("Status kann über Aktionen geändert werden");
                // every new certificate starts 'in_progress' until issued via a dedicated action.
                $data['status'] = 'in_progress';
                break;

            case 'authority_report':
                // CreateAuthorityReport::mutateFormDataBeforeCreate() — email_to/email_from have no
                // form field either; without these, "jetzt absenden" would have no recipient.
                $settings = AuthorityReportSetting::first();
                if ($settings) {
                    $data['email_to'] = $settings->authority_email;
                    $data['email_from'] = config('mail.from.address');
                }
                break;

            case 'suspension':
                // CreateEmployeeSuspension::mutateFormDataBeforeCreate() — no form field for this.
                $data['created_by'] = auth()->id();
                break;
        }

        return $data;
    }

    public function editRecordAction(): Action
    {
        return Action::make('editRecord')
            ->label(t('railsky.actions.edit'))
            ->modalHeading(fn (array $arguments) => t('railsky.actions.edit').' — '.$this->categoryLabel($arguments['category']))
            ->modalSubmitActionLabel(t('railsky.actions.save'))
            ->record(function (array $arguments) {
                [$modelClass] = self::CATEGORY_RESOURCES[$arguments['category']];

                return $modelClass::findOrFail($arguments['recordId']);
            })
            ->authorize(function (array $arguments): bool {
                [$modelClass, $resourceClass] = self::CATEGORY_RESOURCES[$arguments['category']];

                return $resourceClass::canEdit($modelClass::findOrFail($arguments['recordId']));
            })
            ->authorizationNotification()
            ->authorizationMessage(t('railsky.messages.access_denied'))
            // Behördenmeldung only: PDF-generate/-download and "jetzt absenden" reachable straight
            // from the edit modal, next to Speichern/Abbrechen — otherwise there's no way to reach
            // them without closing the modal first and hunting for the row's own small text links.
            ->extraModalFooterActions(function (array $arguments): array {
                if ($arguments['category'] !== 'authority_report') {
                    return [];
                }

                $report = AuthorityReport::find($arguments['recordId']);

                if (! $report) {
                    return [];
                }

                return array_filter([
                    ($report->is_formal && ! $report->is_sent) ? Action::make('modalGeneratePdf')
                        ->label(t('onboarding.confirmation.generate_pdf'))
                        ->icon('heroicon-o-document-text')
                        ->color('info')
                        ->requiresConfirmation()
                        ->action(function () use ($report) {
                            try {
                                $pdfPath = app(AuthorityReportPdfService::class)->generatePdf($report, auth()->user());
                                $report->update(['pdf_path' => $pdfPath]);

                                Notification::make()->success()
                                    ->title(__('railsky.admin.authority_report.messages.pdf_generated_title'))
                                    ->body(__('railsky.admin.authority_report.messages.pdf_generated_body'))
                                    ->send();
                            } catch (\Exception $e) {
                                Notification::make()->danger()
                                    ->title(__('railsky.admin.authority_report.messages.pdf_failed_title'))
                                    ->body($e->getMessage())
                                    ->send();
                            }
                        }) : null,

                    ($report->pdf_path && file_exists(storage_path('app/'.$report->pdf_path))) ? Action::make('modalDownloadPdf')
                        ->label(t('onboarding.confirmation.download_pdf'))
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('info')
                        ->url(route('authority-report.download-pdf', $report))
                        ->openUrlInNewTab() : null,

                    $report->canSend() ? Action::make('modalSendNow')
                        ->label(t('onboarding.confirmation.send_now'))
                        ->icon('heroicon-o-paper-airplane')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading(t('onboarding.confirmation.send_now_heading'))
                        ->modalDescription(t('onboarding.confirmation.send_now_description', ['email' => $report->email_to]))
                        ->action(function () use ($report) {
                            try {
                                app(AuthorityReportService::class)->queueReport($report, auth()->user());

                                Notification::make()->success()
                                    ->title(__('railsky.admin.authority_report.messages.send_queued_title'))
                                    ->body(__('railsky.admin.authority_report.messages.send_queued_body'))
                                    ->send();
                            } catch (\Exception $e) {
                                Notification::make()->danger()
                                    ->title(__('railsky.admin.authority_report.messages.send_failed_title'))
                                    ->body($e->getMessage())
                                    ->send();
                            }
                        }) : null,
                ]);
            })
            ->schema(fn (Schema $schema, array $arguments) => self::CATEGORY_RESOURCES[$arguments['category']][1]::form($schema)->getComponents())
            ->fillForm(function (array $arguments) {
                [$modelClass] = self::CATEGORY_RESOURCES[$arguments['category']];
                $data = $modelClass::findOrFail($arguments['recordId'])->toArray();

                return $this->mapColumnsToFormData($arguments['category'], $data);
            })
            ->action(function (array $data, array $arguments) {
                [$modelClass] = self::CATEGORY_RESOURCES[$arguments['category']];
                $modelClass::findOrFail($arguments['recordId'])->update($this->mapFormDataToColumns($arguments['category'], $data));

                Notification::make()->success()->title(__('railsky.notifications.saved'))->send();
            });
    }

    public function deleteRecordAction(): Action
    {
        return Action::make('deleteRecord')
            ->label(t('railsky.actions.delete'))
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => t('railsky.actions.delete').' — '.$this->categoryLabel($arguments['category']))
            ->authorize(function (array $arguments): bool {
                [$modelClass, $resourceClass] = self::CATEGORY_RESOURCES[$arguments['category']];

                return $resourceClass::canDelete($modelClass::findOrFail($arguments['recordId']));
            })
            ->authorizationNotification()
            ->authorizationMessage(t('railsky.messages.access_denied'))
            ->action(function (array $arguments) {
                [$modelClass] = self::CATEGORY_RESOURCES[$arguments['category']];
                $modelClass::findOrFail($arguments['recordId'])->delete();

                Notification::make()->success()->title(__('railsky.notifications.deleted'))->send();
            });
    }

    /**
     * Used by HasAuthorityReportQuickActions (PDF/Send actions on the "Behördenmeldung" section) —
     * unlike the onboarding wizard, this page shows one row per report, so the relevant report is
     * whichever recordId the clicked row passed via mountAction().
     */
    protected function getAuthorityReportForQuickAction(array $arguments): ?AuthorityReport
    {
        return isset($arguments['recordId']) ? AuthorityReport::find($arguments['recordId']) : null;
    }
}
