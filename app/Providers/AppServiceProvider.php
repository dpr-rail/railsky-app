<?php

namespace App\Providers;

use App\Auth\NoRegenerateSessionGuard;
use App\Models\Employee;
use App\Models\EmployeeActionPlanTask;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\InfElement;
use App\Models\InfLevelCrossing;
use App\Models\InfLine;
use App\Models\InfServiceOrder;
use App\Models\InfTrainPathOrder;
use App\Models\Translation;
use App\Observers\EmployeeAccessControlObserver;
use App\Observers\EmployeeActionPlanTaskObserver;
use App\Observers\EmployeeMonitoringEventExecutionObserver;
use App\Observers\InfElementObserver;
use App\Observers\InfLevelCrossingObserver;
use App\Observers\InfLineObserver;
use App\Observers\InfServiceOrderObserver;
use App\Observers\InfTrainPathOrderObserver;
use App\Observers\TranslationObserver;
use App\Services\AuditLogService;
use App\Services\InfLineAccessService;
use Filament\Actions\Action;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Auth\AuthManager;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use L5Swagger\ConfigFactory;
use Lab404\Impersonate\Events\LeaveImpersonation;
use Lab404\Impersonate\Events\TakeImpersonation;
use OpenApi\Analysers\AttributeAnnotationFactory;
use OpenApi\Analysers\DocBlockAnnotationFactory;
use OpenApi\Analysers\ReflectionAnalyser;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // TCPDF 7 reads its font definitions (JSON, generated from the tc-font-mirror
        // core fonts) from K_PATH_FONTS. Must be defined before the first TCPDF use.
        if (! defined('K_PATH_FONTS')) {
            define('K_PATH_FONTS', resource_path('pdf-fonts').DIRECTORY_SEPARATOR);
        }

        // Restore legacy @OA\... docblock-style Swagger annotation scanning.
        // L5Swagger 10.x hard-codes an AttributeAnnotationFactory-only analyser
        // (PHP 8 attributes), silently dropping the classic PHPDoc-style @OA\...
        // annotations used throughout our Api\V1 controllers — `l5-swagger:generate`
        // would otherwise produce an empty document. Re-add DocBlockAnnotationFactory
        // (swagger-php's own default pairing) by decorating L5Swagger's ConfigFactory
        // rather than writing the analyser object into config() — the latter breaks
        // `php artisan config:cache`, which eagerly var_export()s every config value.
        $this->app->bind(ConfigFactory::class, function () {
            return new class extends ConfigFactory
            {
                public function documentationConfig(?string $documentation = null): array
                {
                    $config = parent::documentationConfig($documentation);

                    $config['scanOptions']['analyser'] = new ReflectionAnalyser([
                        new AttributeAnnotationFactory,
                        new DocBlockAnnotationFactory,
                    ]);

                    return $config;
                }
            };
        });

        // Register infrastructure and personnel subdirectory migrations for auto-discovery
        $this->loadMigrationsFrom([
            database_path('migrations/infrastructure'),
            database_path('migrations/personnel'),
        ]);

        // Register InfLineAccessService as singleton
        $this->app->singleton(InfLineAccessService::class);

        // Override the web guard to use our custom guard without session regeneration
        $this->app->singleton('auth', function ($app) {
            $auth = new AuthManager($app);

            // Override the 'web' guard creator
            $auth->extend('no-regenerate-session', function ($app, $name, array $config) {
                $guard = new NoRegenerateSessionGuard(
                    $name,
                    $app['auth']->createUserProvider($config['provider'] ?? null),
                    $app['session.store']
                );

                if (method_exists($guard, 'setCookieJar')) {
                    $guard->setCookieJar($app['cookie']);
                }

                if (method_exists($guard, 'setDispatcher')) {
                    $guard->setDispatcher($app['events']);
                }

                // If a request is available, set it on the guard
                if (method_exists($guard, 'setRequest')) {
                    $guard->setRequest($app->refresh('request', $guard, 'setRequest'));
                }

                return $guard;
            });

            return $auth;
        });
    }

    public function boot(): void
    {
        // Register observers
        InfElement::observe(InfElementObserver::class);
        InfLevelCrossing::observe(InfLevelCrossingObserver::class);
        InfLine::observe(InfLineObserver::class);
        Employee::observe(EmployeeAccessControlObserver::class);
        EmployeeMonitoringEventExecution::observe(EmployeeMonitoringEventExecutionObserver::class);
        EmployeeActionPlanTask::observe(EmployeeActionPlanTaskObserver::class);
        Translation::observe(TranslationObserver::class);
        InfTrainPathOrder::observe(InfTrainPathOrderObserver::class);
        InfServiceOrder::observe(InfServiceOrderObserver::class);

        // Polymorphic order charges (train path and service orders)
        Relation::morphMap([
            'train_path_order' => InfTrainPathOrder::class,
            'service_order' => InfServiceOrder::class,
        ]);

        // Audit-log impersonation start/end
        Event::listen(TakeImpersonation::class, fn ($e) => app(AuditLogService::class)
            ->logImpersonation('impersonation.start', $e->impersonator, $e->impersonated));
        Event::listen(LeaveImpersonation::class, fn ($e) => app(AuditLogService::class)
            ->logImpersonation('impersonation.end', $e->impersonator, $e->impersonated));

        // Default: row actions as icon-only buttons before the data columns, on every table
        Table::configureUsing(function (Table $table): void {
            $table
                ->recordActionsPosition(RecordActionsPosition::BeforeColumns)
                ->modifyUngroupedRecordActionsUsing(fn (Action $action) => $action->iconButton());
        });
    }
}
