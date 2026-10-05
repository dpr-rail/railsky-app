<?php

use App\Filament\Admin\Resources\ReportScheduleResource\Pages\CreateReportSchedule;
use App\Filament\Admin\Resources\ReportScheduleResource\Pages\EditReportSchedule;
use App\Filament\Admin\Resources\ReportScheduleResource\Pages\ListReportSchedules;
use App\Mail\ScheduledReportMail;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\InstalledModule;
use App\Models\OperationalDivision;
use App\Models\ReportSchedule;
use App\Models\SavedReport;
use App\Models\Settings;
use App\Models\User;
use App\Reporting\ScheduledReportService;
use App\Services\ModuleAccessService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function freeze(string $time): void
{
    Carbon::setTestNow($time);
    CarbonImmutable::setTestNow($time);
}

afterEach(function () {
    Carbon::setTestNow();
    CarbonImmutable::setTestNow();
});

function reportUserWith(array $permissions, ?OperationalDivision $division = null, array $attributes = []): User
{
    $user = User::factory()->create($attributes + ['is_active' => true]);
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }
    $user->givePermissionTo($permissions);
    $division?->users()->attach($user->id);

    return $user;
}

beforeEach(function () {
    Settings::current()->update(['setup_completed' => true]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    foreach (['personal_management', 'report_builder'] as $code) {
        InstalledModule::create(['code' => $code, 'name' => $code, 'item_type' => InstalledModule::TYPE_MODULE, 'is_enabled' => true]);
    }
    app(ModuleAccessService::class)->clearCache();

    $this->divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'SDA', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $this->divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'SDB', 'type' => 'eiu', 'status' => 'active']);
    Employee::factory()->create(['operational_division_id' => $this->divA->id, 'last_name' => 'Alpha']);
    Employee::factory()->create(['operational_division_id' => $this->divB->id, 'last_name' => 'Beta']);

    $perms = ['view_report_builder', 'view_employee'];
    $this->owner = reportUserWith($perms, $this->divA);
    $this->report = SavedReport::create([
        'user_id' => $this->owner->id, 'name' => 'Staff list', 'dataset' => 'employee', 'chart_type' => 'table',
        'definition' => ['mode' => 'detail', 'fields' => [['field' => 'last_name']], 'limit' => 50],
    ]);
    $this->makeSchedule = fn (array $overrides = []) => ReportSchedule::create($overrides + [
        'saved_report_id' => $this->report->id, 'user_id' => $this->owner->id, 'frequency' => 'daily',
        'time_of_day' => '08:00', 'format' => 'csv', 'recipient_user_ids' => [$this->owner->id],
    ]);
    Mail::fake();
});

describe('timing', function () {
    it('computes the next run strictly after now', function (array $attrs, string $expected) {
        freeze('2026-10-14 10:00:00'); // a Wednesday

        $schedule = new ReportSchedule($attrs);

        expect($schedule->computeNextRun()->format('Y-m-d H:i'))->toBe($expected);
    })->with([
        'daily, time still ahead today' => [['frequency' => 'daily', 'time_of_day' => '12:00'], '2026-10-14 12:00'],
        'daily, time already passed' => [['frequency' => 'daily', 'time_of_day' => '08:00'], '2026-10-15 08:00'],
        'daily, exactly now goes to tomorrow' => [['frequency' => 'daily', 'time_of_day' => '10:00'], '2026-10-15 10:00'],
        'weekly Monday' => [['frequency' => 'weekly', 'weekday' => 1, 'time_of_day' => '08:00'], '2026-10-19 08:00'],
        'weekly Wednesday, already passed' => [['frequency' => 'weekly', 'weekday' => 3, 'time_of_day' => '09:00'], '2026-10-21 09:00'],
        'weekly Wednesday, still ahead' => [['frequency' => 'weekly', 'weekday' => 3, 'time_of_day' => '11:00'], '2026-10-14 11:00'],
        'weekly Sunday' => [['frequency' => 'weekly', 'weekday' => 7, 'time_of_day' => '08:00'], '2026-10-18 08:00'],
        'monthly on the 15th' => [['frequency' => 'monthly', 'day_of_month' => 15, 'time_of_day' => '08:00'], '2026-10-15 08:00'],
        'monthly on the 1st (passed)' => [['frequency' => 'monthly', 'day_of_month' => 1, 'time_of_day' => '08:00'], '2026-11-01 08:00'],
        'monthly on the 14th, time passed' => [['frequency' => 'monthly', 'day_of_month' => 14, 'time_of_day' => '09:00'], '2026-11-14 09:00'],
        'monthly on the 28th' => [['frequency' => 'monthly', 'day_of_month' => 28, 'time_of_day' => '08:00'], '2026-10-28 08:00'],
    ]);

    it('keeps next_run_at in step with the timing fields, not with status updates', function () {
        freeze('2026-10-14 10:00:00');
        $s = ($this->makeSchedule)();
        expect($s->next_run_at->format('Y-m-d H:i'))->toBe('2026-10-15 08:00');

        $s->update(['time_of_day' => '12:00']);
        expect($s->fresh()->next_run_at->format('Y-m-d H:i'))->toBe('2026-10-14 12:00');

        $next = $s->fresh()->next_run_at;
        $s->forceFill(['last_status' => 'ok', 'last_run_at' => now()])->save();
        expect($s->fresh()->next_run_at->equalTo($next))->toBeTrue();

        $s->update(['is_active' => false]);
        expect($s->fresh()->next_run_at)->toBeNull();

        $s->update(['is_active' => true]);
        expect($s->fresh()->next_run_at)->not->toBeNull();
    });

    it('expands roles to active users with an address and removes duplicates', function () {
        $role = Role::findOrCreate('planner', 'web');
        $inRole = reportUserWith([], null, ['email' => 'role@example.test']);
        $inRole->assignRole($role);
        $inactive = reportUserWith([], null, ['email' => 'off@example.test', 'is_active' => false]);
        $inactive->assignRole($role);
        $direct = reportUserWith([], null, ['email' => 'direct@example.test']);
        $direct->assignRole($role); // listed directly AND via role

        $schedule = ($this->makeSchedule)(['recipient_user_ids' => [$direct->id, $inactive->id], 'recipient_roles' => ['planner']]);

        expect($schedule->recipients()->pluck('email')->sort()->values()->all())->toBe(['direct@example.test', 'role@example.test']);
    });
});

describe('sending', function () {
    it('sends each recipient only the data they may see, and skips those without access', function () {
        $inA = reportUserWith(['view_employee'], $this->divA, ['email' => 'a@example.test']);
        $inB = reportUserWith(['view_employee'], $this->divB, ['email' => 'b@example.test']);
        $noAccess = reportUserWith([], $this->divA, ['email' => 'none@example.test']); // may not view employees at all

        $schedule = ($this->makeSchedule)(['recipient_user_ids' => [$inA->id, $inB->id, $noAccess->id]]);
        $result = app(ScheduledReportService::class)->send($schedule);

        expect($result)->toMatchArray(['sent' => 2, 'skipped' => 1, 'failed' => 0, 'status' => 'ok']);
        Mail::assertSent(ScheduledReportMail::class, 2);
        Mail::assertNotSent(ScheduledReportMail::class, fn ($m) => $m->hasTo('none@example.test'));

        $contentFor = fn (string $email) => Mail::sent(ScheduledReportMail::class, fn ($m) => $m->hasTo($email))->first()->content;
        expect($contentFor('a@example.test'))->toContain('Alpha')->not->toContain('Beta')
            ->and($contentFor('b@example.test'))->toContain('Beta')->not->toContain('Alpha');

        expect($schedule->fresh()->last_message)->toContain('none@example.test');
    });

    it('attaches the chosen format with a safe file name and a link to the report', function () {
        foreach (['csv' => 'text/csv', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'pdf' => 'application/pdf'] as $format => $mime) {
            Mail::fake();
            app(ScheduledReportService::class)->send(($this->makeSchedule)(['format' => $format]));

            Mail::assertSent(ScheduledReportMail::class, fn ($m) => $m->mime === $mime
                && str_ends_with($m->filename, ".{$format}")
                && str_contains($m->filename, 'staff-list')
                && str_contains($m->openUrl, 'report-builder')
                && $m->rows >= 1);
        }
    });

    it('runs due schedules once, advances the next run, and never sends the same run twice', function () {
        freeze('2026-10-14 07:59:00');
        $schedule = ($this->makeSchedule)(['time_of_day' => '08:00']);

        expect(app(ScheduledReportService::class)->runDue())->toBe(['processed' => 0, 'sent' => 0]); // not due yet

        freeze('2026-10-14 08:00:30');
        expect(app(ScheduledReportService::class)->runDue())->toBe(['processed' => 1, 'sent' => 1]);
        expect(app(ScheduledReportService::class)->runDue())->toBe(['processed' => 0, 'sent' => 0]); // already claimed
        Mail::assertSent(ScheduledReportMail::class, 1);

        $fresh = $schedule->fresh();
        expect($fresh->next_run_at->format('Y-m-d H:i'))->toBe('2026-10-15 08:00')
            ->and($fresh->last_status)->toBe('ok')
            ->and($fresh->last_run_at)->not->toBeNull();
    });

    it('catches up with ONE run after downtime instead of replaying every missed run', function () {
        freeze('2026-10-14 07:00:00');
        ($this->makeSchedule)(['time_of_day' => '08:00']);

        freeze('2026-10-20 12:00:00'); // server was off for six days
        app(ScheduledReportService::class)->runDue();

        Mail::assertSent(ScheduledReportMail::class, 1);
        expect(ReportSchedule::first()->next_run_at->format('Y-m-d H:i'))->toBe('2026-10-21 08:00');
    });

    it('ignores inactive schedules and does nothing while the module is off', function () {
        freeze('2026-10-14 07:00:00');
        ($this->makeSchedule)(['time_of_day' => '08:00', 'is_active' => false]);
        $active = ($this->makeSchedule)(['time_of_day' => '08:00']);

        freeze('2026-10-14 09:00:00');
        InstalledModule::where('code', 'report_builder')->update(['is_enabled' => false]);
        app(ModuleAccessService::class)->clearCache();
        expect(app(ScheduledReportService::class)->runDue())->toBe(['processed' => 0, 'sent' => 0]);

        InstalledModule::where('code', 'report_builder')->update(['is_enabled' => true]);
        app(ModuleAccessService::class)->clearCache();
        expect(app(ScheduledReportService::class)->runDue())->toBe(['processed' => 1, 'sent' => 1]);
        expect($active->fresh()->last_status)->toBe('ok');
    });

    it('pauses a schedule whose owner lost access', function () {
        freeze('2026-10-14 07:00:00');
        $schedule = ($this->makeSchedule)(['time_of_day' => '08:00']);
        $this->owner->revokePermissionTo('view_report_builder');
        $this->owner->unsetRelation('permissions');

        freeze('2026-10-14 09:00:00');
        app(ScheduledReportService::class)->runDue();

        Mail::assertNothingSent();
        $fresh = $schedule->fresh();
        expect($fresh->is_active)->toBeFalse()->and($fresh->last_status)->toBe('paused')->and($fresh->next_run_at)->toBeNull();
    });

    it('pauses when the owner is deactivated or the report is no longer visible to them', function () {
        $schedule = ($this->makeSchedule)();
        $this->owner->update(['is_active' => false]);
        app(ScheduledReportService::class)->send($schedule->fresh());
        expect($schedule->fresh()->last_status)->toBe('paused');

        $this->owner->update(['is_active' => true]);
        $other = reportUserWith(['view_report_builder', 'view_employee']);
        $foreign = SavedReport::create(['user_id' => $other->id, 'name' => 'Private', 'dataset' => 'employee', 'definition' => ['mode' => 'detail', 'fields' => [['field' => 'last_name']]], 'visibility' => 'private']);
        $stolen = ($this->makeSchedule)(['saved_report_id' => $foreign->id]);   // owner schedules a report they cannot see
        app(ScheduledReportService::class)->send($stolen);

        expect($stolen->fresh()->last_status)->toBe('paused');
        Mail::assertNothingSent();
    });

    it('counts failures and pauses after repeated ones; one success resets the counter', function () {
        Mail::swap(new \Illuminate\Mail\MailManager(app())); // the real (array) mailer rejects invalid addresses, the fake does not
        $broken = reportUserWith(['view_employee'], $this->divA, ['email' => 'not an address']);
        $schedule = ($this->makeSchedule)(['recipient_user_ids' => [$broken->id]]);
        $service = app(ScheduledReportService::class);

        foreach (range(1, ReportSchedule::MAX_FAILURES - 1) as $i) {
            expect($service->send($schedule->fresh())['status'])->toBe('failed');
        }
        expect($schedule->fresh()->consecutive_failures)->toBe(ReportSchedule::MAX_FAILURES - 1)->and($schedule->fresh()->is_active)->toBeTrue();

        $service->send($schedule->fresh());
        $fresh = $schedule->fresh();
        expect($fresh->is_active)->toBeFalse()->and($fresh->last_message)->toContain(__('railsky.report_schedules.status_message.disabled'));

        Mail::fake();
        $ok = ($this->makeSchedule)(['consecutive_failures' => 3]);
        $service->send($ok);
        expect($ok->fresh()->consecutive_failures)->toBe(0);
    });

    it('reports "partial" when some mails fail and others go out', function () {
        Mail::swap(new \Illuminate\Mail\MailManager(app()));
        $good = reportUserWith(['view_employee'], $this->divA, ['email' => 'good@example.test']);
        $bad = reportUserWith(['view_employee'], $this->divA, ['email' => 'not an address']);
        $schedule = ($this->makeSchedule)(['recipient_user_ids' => [$good->id, $bad->id]]);

        $result = app(ScheduledReportService::class)->send($schedule);

        expect($result)->toMatchArray(['sent' => 1, 'failed' => 1, 'status' => 'partial']);
        expect($schedule->fresh()->consecutive_failures)->toBe(0); // partial success is not a failure streak
    });

    it('writes an audit entry per recipient without copying the data', function () {
        $inB = reportUserWith(['view_employee'], $this->divB, ['email' => 'b@example.test']);
        app(ScheduledReportService::class)->send(($this->makeSchedule)(['recipient_user_ids' => [$this->owner->id, $inB->id]]));

        $entries = AuditLog::where('event', 'report_export')->get();
        expect($entries)->toHaveCount(2)
            ->and($entries->pluck('user_id')->sort()->values()->all())->toBe(collect([$this->owner->id, $inB->id])->sort()->values()->all())
            ->and($entries->every(fn ($e) => $e->new_values['channel'] === 'scheduled-mail' && $e->tags === 'export'))->toBeTrue()
            ->and(json_encode($entries->pluck('new_values')))->not->toContain('Alpha');
    });

    it('sends a test only to the chosen user and leaves the schedule untouched', function () {
        freeze('2026-10-14 07:00:00');
        $other = reportUserWith(['view_employee'], $this->divA, ['email' => 'other@example.test']);
        $schedule = ($this->makeSchedule)(['recipient_user_ids' => [$other->id]]);
        $next = $schedule->next_run_at;

        $result = app(ScheduledReportService::class)->send($schedule, $this->owner);

        expect($result['sent'])->toBe(1);
        Mail::assertSent(ScheduledReportMail::class, fn ($m) => $m->hasTo($this->owner->email) && ! $m->hasTo('other@example.test'));
        $fresh = $schedule->fresh();
        expect($fresh->last_run_at)->toBeNull()->and($fresh->last_status)->toBeNull()->and($fresh->next_run_at->equalTo($next))->toBeTrue();
    });

    it('does not leave the sending user logged in', function () {
        $this->actingAs($this->owner);
        app(ScheduledReportService::class)->send(($this->makeSchedule)(['recipient_user_ids' => [reportUserWith(['view_employee'], $this->divB)->id]]));
        expect(auth()->id())->toBe($this->owner->id);

        auth()->forgetUser();
        app(ScheduledReportService::class)->send(($this->makeSchedule)());
        expect(auth()->check())->toBeFalse();
    });
});

describe('command', function () {
    it('sends due schedules and can force a single one', function () {
        freeze('2026-10-14 07:00:00');
        $schedule = ($this->makeSchedule)(['time_of_day' => '08:00']);

        Artisan::call('reports:send-scheduled');
        Mail::assertNothingSent();

        $this->artisan('reports:send-scheduled', ['--schedule' => $schedule->id])->expectsOutputToContain('ok')->assertSuccessful();
        Mail::assertSent(ScheduledReportMail::class, 1);

        $this->artisan('reports:send-scheduled', ['--schedule' => 99999])->assertFailed();
    });

    it('is registered with the scheduler', function () {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->map->command;

        expect($events->contains(fn ($c) => str_contains((string) $c, 'reports:send-scheduled')))->toBeTrue();
    });
});

describe('management screen', function () {
    beforeEach(function () {
        $this->manager = reportUserWith(['view_report_builder', 'view_report_schedule', 'create_report_schedule', 'update_report_schedule', 'delete_report_schedule', 'view_employee'], $this->divA);
        $this->myReport = SavedReport::create([
            'user_id' => $this->manager->id, 'name' => 'My list', 'dataset' => 'employee', 'chart_type' => 'table',
            'definition' => ['mode' => 'detail', 'fields' => [['field' => 'last_name']], 'limit' => 50],
        ]);
        $this->mine = ($this->makeSchedule)(['user_id' => $this->manager->id, 'saved_report_id' => $this->myReport->id]);
        $this->others = ($this->makeSchedule)(['user_id' => $this->owner->id]);
    });

    it('lists only the own schedules, tenant admins see all', function () {
        Livewire::actingAs($this->manager)->test(ListReportSchedules::class)
            ->assertCanSeeTableRecords([$this->mine])->assertCanNotSeeTableRecords([$this->others]);

        $admin = reportUserWith(['view_report_builder', 'view_report_schedule']);
        $admin->assignRole(Role::findOrCreate('tenant_admin', 'web'));

        Livewire::actingAs($admin)->test(ListReportSchedules::class)->assertCanSeeTableRecords([$this->mine, $this->others]);
    });

    it('creates a schedule owned by the current user with a computed next run', function () {
        freeze('2026-10-14 10:00:00');

        Livewire::actingAs($this->manager)->test(CreateReportSchedule::class)
            ->fillForm(['saved_report_id' => $this->myReport->id, 'frequency' => 'monthly', 'day_of_month' => 5, 'time_of_day' => '07:30', 'format' => 'xlsx', 'recipient_user_ids' => [$this->manager->id], 'recipient_roles' => [], 'is_active' => true])
            ->call('create')->assertHasNoFormErrors();

        $created = ReportSchedule::where('user_id', $this->manager->id)->latest('id')->first();
        expect($created->frequency)->toBe('monthly')
            ->and($created->weekday)->toBeNull()
            ->and($created->day_of_month)->toBe(5)
            ->and($created->next_run_at->format('Y-m-d H:i'))->toBe('2026-11-05 07:30');
    });

    it('validates the frequency fields and the recipients', function () {
        $page = Livewire::actingAs($this->manager)->test(CreateReportSchedule::class);

        $page->fillForm(['saved_report_id' => $this->myReport->id, 'frequency' => 'weekly', 'weekday' => null, 'time_of_day' => '08:00', 'format' => 'pdf', 'recipient_user_ids' => [], 'recipient_roles' => []])
            ->call('create')->assertHasFormErrors(['weekday', 'recipient_user_ids', 'recipient_roles']);

        $page->fillForm(['frequency' => 'monthly', 'day_of_month' => null])->call('create')->assertHasFormErrors(['day_of_month']);
    });

    it('preselects the report and the current user when opened from the report list', function () {
        Livewire::actingAs($this->manager)->withQueryParams(['report' => $this->myReport->id])->test(CreateReportSchedule::class)
            ->assertFormSet(['saved_report_id' => $this->myReport->id, 'frequency' => 'weekly', 'recipient_user_ids' => [$this->manager->id]]);
    });

    it('lets owners edit their schedule but not other people\'s', function () {
        Livewire::actingAs($this->manager)->test(EditReportSchedule::class, ['record' => $this->mine->getKey()])->assertSuccessful();

        $this->actingAs($this->manager);
        expect(\App\Filament\Admin\Resources\ReportScheduleResource::canEdit($this->mine))->toBeTrue()
            ->and(\App\Filament\Admin\Resources\ReportScheduleResource::canEdit($this->others))->toBeFalse()
            ->and(\App\Filament\Admin\Resources\ReportScheduleResource::canDelete($this->others))->toBeFalse();
    });

    it('sends a test mail to the current user only via the table action', function () {
        $this->mine->update(['recipient_user_ids' => [reportUserWith(['view_employee'], $this->divA, ['email' => 'other@example.test'])->id]]);

        Livewire::actingAs($this->manager)->test(ListReportSchedules::class)->callTableAction('send_me', $this->mine);

        Mail::assertSent(ScheduledReportMail::class, 1);
        Mail::assertSent(ScheduledReportMail::class, fn ($m) => $m->hasTo($this->manager->email));
    });
});
