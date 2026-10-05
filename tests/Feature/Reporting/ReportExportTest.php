<?php

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\InstalledModule;
use App\Models\OperationalDivision;
use App\Models\SavedReport;
use App\Models\Settings;
use App\Models\User;
use App\Reporting\Dataset;
use App\Reporting\Field;
use App\Reporting\PivotService;
use App\Reporting\ReportExportService;
use App\Reporting\ResultShape;
use App\Services\ModuleAccessService;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

class ExportTestRow extends Model
{
    protected $table = 'export_test_rows';

    public $timestamps = false;

    protected $guarded = [];
}

const TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

function exportService(): ReportExportService
{
    return app(ReportExportService::class);
}

function exportDataset(): Dataset
{
    $f = fn (string $c, string $t) => new Field($c, 'export_test_rows', $c, ucfirst($c), $t);

    return new Dataset('export_test_row', 'Export test', ExportTestRow::class, stdClass::class, 'export_test_rows', collect([
        'team' => $f('team', Field::TYPE_DIMENSION), 'status' => $f('status', Field::TYPE_DIMENSION), 'amount' => $f('amount', Field::TYPE_MEASURE),
    ]));
}

describe('export service', function () {
    beforeEach(function () {
        app()->setLocale('en');
        Schema::create('export_test_rows', function ($t) {
            $t->id();
            $t->string('team')->nullable();
            $t->string('status')->nullable();
            $t->decimal('amount', 8, 2)->nullable();
        });
        DB::table('export_test_rows')->insert([
            ['team' => 'A', 'status' => 'open', 'amount' => 10.5],
            ['team' => 'A', 'status' => 'done', 'amount' => 4],
            ['team' => 'B', 'status' => 'open', 'amount' => 20],
        ]);
    });

    it('flattens a flat result into headers, rows and a total row', function () {
        $table = exportService()->table(ResultShape::flat('Team', ['A', 'B'], ['Count' => [2, 3], 'Sum' => [10.5, 20]], [5, 30.5]));

        expect($table['headers'])->toBe(['Team', 'Count', 'Sum'])
            ->and($table['rows'])->toBe([['A', 2, 10.5], ['B', 3, 20]])
            ->and($table['footer'])->toBe(['Total', 5, 30.5])
            ->and($table['numeric'])->toBe([false, true, true]);
    });

    it('flattens a pivot with column fields: one column per pivoted value plus totals', function () {
        $result = app(PivotService::class)->run(exportDataset(), [
            'rows' => [['field' => 'team']], 'columns' => [['field' => 'status']], 'values' => [['field' => 'amount', 'agg' => 'sum']],
        ]);
        $table = exportService()->table($result);

        expect($table['headers'])->toBe(['Team', 'done — Sum (Amount)', 'open — Sum (Amount)', 'Total — Sum (Amount)'])
            ->and($table['rows'][0])->toBe(['A', 4, 10.5, 14.5])
            ->and($table['rows'][1])->toBe(['B', null, 20, 20])
            ->and($table['footer'])->toBe(['Total', 4, 30.5, 34.5]);
    });

    it('flattens a detail list with yes/no instead of booleans', function () {
        $table = exportService()->table(['kind' => 'detail', 'headers' => ['Name', 'Active', 'Amount'], 'types' => ['dimension', 'boolean', 'measure'], 'records' => [['A', true, 1.5], ['B', false, null]], 'truncated' => false]);

        expect($table['rows'])->toBe([['A', 'Yes', 1.5], ['B', 'No', null]])->and($table['footer'])->toBeNull();
    });

    it('writes CSV with BOM and delimiter, a decimal comma in German, and neutralizes formulas', function () {
        app()->setLocale('de');
        $csv = exportService()->csv(['headers' => ['Name', 'Wert'], 'rows' => [['=HYPERLINK("http://evil")', 10.5], ['+1', 3], ['-x', 1], ['@SUM(A1)', null], ['normal', -2.25]], 'footer' => ['Gesamt', 12], 'numeric' => [false, true]]);

        expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue();
        $lines = array_map('str_getcsv', explode("\n", trim(substr($csv, 3))), array_fill(0, 7, ';'));

        expect($lines[0])->toBe(['Name', 'Wert'])
            ->and($lines[1])->toBe(["'=HYPERLINK(\"http://evil\")", '10,5'])   // decimal comma, formula neutralized
            ->and($lines[2][0])->toBe("'+1")
            ->and($lines[3][0])->toBe("'-x")
            ->and($lines[4])->toBe(["'@SUM(A1)", ''])
            ->and($lines[5])->toBe(['normal', '-2,25'])                          // a real negative number stays a number
            ->and($lines[6])->toBe(['Gesamt', '12']);
    });

    it('uses a dot as decimal separator in English', function () {
        $csv = exportService()->csv(['headers' => ['v'], 'rows' => [[10.5]], 'footer' => null, 'numeric' => [true]]);

        expect($csv)->toContain('10.5');
    });

    it('writes XLSX with real numbers and never turns text into formulas', function () {
        $binary = exportService()->xlsx(['headers' => ['Name', 'Amount'], 'rows' => [['=1+1', 10.5], ['plain', 3]], 'footer' => ['Total', 13.5], 'numeric' => [false, true]], 'My [report]: x/y');
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $binary);
        $sheet = IOFactory::load($path)->getActiveSheet();
        unlink($path);

        expect($sheet->getTitle())->toBe('My  report   x y')            // forbidden characters removed
            ->and($sheet->getCell('A1')->getValue())->toBe('Name')
            ->and($sheet->getCell('A1')->getStyle()->getFont()->getBold())->toBeTrue()
            ->and($sheet->getCell('A2')->getValue())->toBe('=1+1')
            ->and($sheet->getCell('A2')->getDataType())->toBe('s')         // string, not a formula
            ->and($sheet->getCell('B2')->getValue())->toBe(10.5)
            ->and($sheet->getCell('B4')->getValue())->toBe(13.5);
    });

    it('renders a PDF, with and without a chart', function () {
        $table = exportService()->table(ResultShape::flat('Team', ['A'], ['Count' => [2]], [2]));
        $meta = ['title' => 'Staff', 'dataset' => 'Employees', 'mode' => 'pivot', 'user' => 'Tester', 'generated_at' => '01/01/2026 10:00'];

        expect(str_starts_with(exportService()->pdf($table, $meta), '%PDF'))->toBeTrue()
            ->and(str_starts_with(exportService()->pdf($table, $meta, base64_decode(TINY_PNG)), '%PDF'))->toBeTrue();
    });

    it('only accepts a real, reasonably sized PNG as chart image', function () {
        $png = base64_decode(TINY_PNG);

        expect(exportService()->chartImage('data:image/png;base64,'.TINY_PNG))->toBe($png)
            ->and(exportService()->chartImage(null))->toBeNull()
            ->and(exportService()->chartImage('data:image/jpeg;base64,'.TINY_PNG))->toBeNull()          // wrong type
            ->and(exportService()->chartImage('data:image/png;base64,@@@not-base64@@@'))->toBeNull()
            ->and(exportService()->chartImage('data:image/png;base64,'.base64_encode('<?php evil ?>')))->toBeNull() // not PNG bytes
            ->and(exportService()->chartImage('data:image/png;base64,'.str_repeat('A', 4_000_001)))->toBeNull(); // too large
    });

    it('builds safe file names', function () {
        expect(exportService()->filename('Mängel / Burn-up ../../x', 'csv'))->toMatch('/^[a-z0-9-]+-\d{8}\.csv$/')
            ->and(exportService()->filename('   ', 'pdf'))->toMatch('/^report-\d{8}\.pdf$/');
    });
});

describe('export endpoint', function () {
    beforeEach(function () {
        Settings::current()->update(['setup_completed' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        foreach ([['personal_management', InstalledModule::TYPE_MODULE], ['report_builder', InstalledModule::TYPE_MODULE]] as [$code, $type]) {
            InstalledModule::create(['code' => $code, 'name' => $code, 'item_type' => $type, 'is_enabled' => true]);
        }
        app(ModuleAccessService::class)->clearCache();
        foreach (['view_report_builder', 'view_employee'] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        $this->user = User::factory()->create(['is_active' => true]);
        $this->user->givePermissionTo(['view_report_builder', 'view_employee']);

        $division = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVX', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
        $this->division = $division;
        Employee::factory()->create(['operational_division_id' => $division->id, 'last_name' => '=HYPERLINK("http://evil")']);
        Employee::factory()->create(['operational_division_id' => $division->id, 'last_name' => 'Normal']);
        $this->divisionUser = $division;
        $division->users()->attach($this->user->id);

        $this->payload = ['format' => 'csv', 'dataset' => 'employee', 'name' => 'Staff list', 'definition' => ['mode' => 'detail', 'fields' => [['field' => 'last_name']], 'sort' => ['field' => 'last_name', 'dir' => 'asc']]];
    });

    it('downloads a CSV of the open report with neutralized formulas and an audit entry', function () {
        $response = $this->actingAs($this->user)->postJson(route('report-builder.export'), $this->payload);

        $response->assertOk();
        expect($response->headers->get('Content-Disposition'))->toContain('attachment; filename="staff-list-')->toContain('.csv"')
            ->and($response->headers->get('Content-Type'))->toContain('text/csv')
            ->and($response->headers->get('Cache-Control'))->toContain('no-store');

        $body = $response->getContent();
        expect($body)->toContain("'=HYPERLINK")->and($body)->toContain('Normal');

        $audit = AuditLog::where('event', 'report_export')->latest('id')->first();
        expect($audit)->not->toBeNull()
            ->and($audit->user_id)->toBe($this->user->id)
            ->and($audit->new_values)->toMatchArray(['format' => 'csv', 'dataset' => 'employee', 'rows' => 2])
            ->and($audit->auditable_label)->toBe('Staff list');
        // the data itself is not copied into the audit log
        expect(json_encode($audit->new_values))->not->toContain('Normal');
    });

    it('exports XLSX and PDF', function () {
        $xlsx = $this->actingAs($this->user)->postJson(route('report-builder.export'), ['format' => 'xlsx'] + $this->payload);
        $pdf = $this->actingAs($this->user)->postJson(route('report-builder.export'), ['format' => 'pdf', 'chart_png' => 'data:image/png;base64,'.TINY_PNG] + $this->payload);

        expect(str_starts_with($xlsx->getContent(), 'PK'))->toBeTrue()                 // zip container
            ->and($xlsx->headers->get('Content-Type'))->toContain('spreadsheetml')
            ->and(str_starts_with($pdf->getContent(), '%PDF'))->toBeTrue();
    });

    it('is forbidden without the report permission and for guests', function () {
        $this->postJson(route('report-builder.export'), $this->payload)->assertUnauthorized();

        $other = User::factory()->create(['is_active' => true]);
        $other->givePermissionTo('view_employee');
        $this->actingAs($other)->postJson(route('report-builder.export'), $this->payload)->assertForbidden();
        expect(AuditLog::where('event', 'report_export')->count())->toBe(0);
    });

    it('is forbidden while the report module is switched off', function () {
        InstalledModule::where('code', 'report_builder')->update(['is_enabled' => false]);
        app(ModuleAccessService::class)->clearCache();

        $this->actingAs($this->user)->postJson(route('report-builder.export'), $this->payload)->assertForbidden();
    });

    it('rejects bad input without leaking details', function () {
        $this->actingAs($this->user)->postJson(route('report-builder.export'), ['format' => 'exe'] + $this->payload)->assertUnprocessable();
        $this->actingAs($this->user)->postJson(route('report-builder.export'), ['dataset' => 'nope'] + $this->payload)->assertUnprocessable()->assertJsonStructure(['error']);
        $this->actingAs($this->user)->postJson(route('report-builder.export'), ['definition' => ['mode' => 'detail', 'fields' => [['field' => 'iban']]]] + $this->payload)->assertUnprocessable();
        expect(AuditLog::where('event', 'report_export')->count())->toBe(0);
    });

    it('does not export data of divisions the user cannot access', function () {
        $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVY', 'type' => 'eiu', 'status' => 'active']);
        Employee::factory()->create(['operational_division_id' => $divB->id, 'last_name' => 'OtherDivision']);

        $body = $this->actingAs($this->user)->postJson(route('report-builder.export'), $this->payload)->getContent();

        expect($body)->not->toContain('OtherDivision');
    });

    it('exports saved reports the user may see and hides the rest', function () {
        $definition = $this->payload['definition'];
        $mine = SavedReport::create(['user_id' => $this->user->id, 'name' => 'Mine', 'dataset' => 'employee', 'definition' => $definition, 'visibility' => 'private']);
        $foreign = SavedReport::create(['user_id' => User::factory()->create()->id, 'name' => 'Foreign', 'dataset' => 'employee', 'definition' => $definition, 'visibility' => 'private']);
        $shared = SavedReport::create(['user_id' => $foreign->user_id, 'name' => 'Shared', 'dataset' => 'employee', 'definition' => $definition, 'visibility' => 'all']);

        $this->actingAs($this->user);
        $this->get(route('report-builder.export-saved', [$mine, 'csv']))->assertOk();
        $this->get(route('report-builder.export-saved', [$shared, 'xlsx']))->assertOk();
        $this->get(route('report-builder.export-saved', [$foreign, 'csv']))->assertNotFound();
        $this->get(route('report-builder.export-saved', [$mine, 'exe']))->assertNotFound();

        expect(AuditLog::where('event', 'report_export')->pluck('auditable_id')->all())->toContain($mine->id, $shared->id)->not->toContain($foreign->id);
    });
});
