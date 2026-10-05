<?php

namespace Tests\Support;

use App\Models\InfElement;
use App\Models\InfElementType;
use App\Models\InfLine;
use App\Models\InfRailwayOperator;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOrder;
use App\Models\InfTrainPathStop;
use App\Models\InstalledModule;
use App\Models\Settings;
use App\Models\User;
use App\Services\ModuleAccessService;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

/**
 * Small, explicit fixtures for the infrastructure/timetable tests (there are no factories for these
 * models). Everything here creates real rows, so tests exercise the real queries.
 */
final class TimetableFixtures
{
    /** Infrastructure module + timetable feature on, setup wizard done, admin panel selected. */
    public static function enableTimetable(): void
    {
        Settings::current()->update(['setup_completed' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        InstalledModule::updateOrCreate(['code' => 'infrastructure_module'], ['name' => 'Infrastructure', 'item_type' => InstalledModule::TYPE_MODULE, 'is_enabled' => true]);
        InstalledModule::updateOrCreate(['code' => 'inf_timetable_management'], ['name' => 'Timetable', 'item_type' => InstalledModule::TYPE_FEATURE, 'parent_module_code' => 'infrastructure_module', 'is_enabled' => true]);
        app(ModuleAccessService::class)->clearCache();
    }

    /** An infrastructure admin who passes every permission check (resources check Spatie permissions). */
    public static function admin(): User
    {
        Gate::before(fn () => true);
        $user = User::factory()->create(['is_active' => true, 'user_type' => 'tenant_admin']);
        $user->assignRole(Role::findOrCreate('tenant_admin', 'web'));

        return $user;
    }

    public static function line(array $attributes = []): InfLine
    {
        return InfLine::create($attributes + ['code' => 'L-'.uniqid(), 'name' => 'Test line']);
    }

    public static function elementType(string $code, array $attributes = []): InfElementType
    {
        return InfElementType::firstOrCreate(['code' => $code], $attributes + [
            'name_de' => ucfirst(str_replace('_', ' ', $code)),
            'is_point_element' => true,
            'is_active' => true,
        ]);
    }

    public static function element(InfLine $line, InfElementType|string $type, float $km, string $code, ?string $name = null, array $attributes = []): InfElement
    {
        $type = is_string($type) ? self::elementType($type) : $type;

        return InfElement::create($attributes + [
            'line_id' => $line->id,
            'element_type_id' => $type->id,
            'code' => $code,
            'name' => $name ?? "Element {$code}",
            'km_from' => $km,
        ]);
    }

    public static function order(InfLine $line, string $status = InfTrainPathOrder::STATUS_OPEN): InfTrainPathOrder
    {
        $operator = InfRailwayOperator::firstOrCreate(['name' => 'Test EVU']);

        return InfTrainPathOrder::create([
            'line_id' => $line->id,
            'railway_operator_id' => $operator->id,
            'order_number' => 'ORD-'.uniqid(),
            'title' => 'Test order',
            'status' => $status,
        ]);
    }

    /** @param  list<string>  $operatingDates  Y-m-d */
    public static function trainPath(InfLine $line, array $attributes = [], array $operatingDates = []): InfTrainPath
    {
        $path = InfTrainPath::create($attributes + [
            'line_id' => $line->id,
            'train_number' => (string) random_int(10000, 99999),
            'train_type' => InfTrainPath::TYPE_PASSENGER,
            'status' => InfTrainPath::STATUS_CONFIRMED,
        ]);

        // Inserted as a plain date: through the model the "date" cast stores "Y-m-d 00:00:00", which SQLite
        // (the test database) would not match against a "Y-m-d" comparison the way PostgreSQL's date column does.
        foreach ($operatingDates as $date) {
            DB::table('inf_train_path_operating_days')->insert(['train_path_id' => $path->id, 'operating_date' => $date]);
        }

        return $path;
    }

    public static function stop(InfTrainPath $path, InfElement $element, int $order, array $attributes = []): InfTrainPathStop
    {
        return $path->stops()->create($attributes + ['element_id' => $element->id, 'sort_order' => $order]);
    }
}
