<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\EmployeeActionPlanTask;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\InfElement;
use App\Models\InfLevelCrossing;
use App\Models\InfLine;
use App\Models\InfTrainPathOrder;
use App\Models\Translation;
use App\Observers\EmployeeAccessControlObserver;
use App\Observers\EmployeeActionPlanTaskObserver;
use App\Observers\EmployeeMonitoringEventExecutionObserver;
use App\Observers\InfElementObserver;
use App\Observers\InfLevelCrossingObserver;
use App\Observers\InfLineObserver;
use App\Observers\InfTrainPathOrderObserver;
use App\Observers\TranslationObserver;
use App\Services\AuditLogService;
use App\Services\InfLineAccessService;
use App\Translation\DatabaseTranslationLoader;
use Filament\Actions\Action;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Lab404\Impersonate\Events\LeaveImpersonation;
use Lab404\Impersonate\Events\TakeImpersonation;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Restore legacy @OA\... docblock-style Swagger annotation scanning.
        // L5Swagger 10.x hard-codes an AttributeAnnotationFactory-only analyser
        // (PHP 8 attributes), silently dropping the classic PHPDoc-style @OA\...
        // annotations used throughout our Api\V1 controllers — `l5-swagger:generate`
        // would otherwise produce an empty document. Re-add DocBlockAnnotationFactory
        // (swagger-php's own default pairing) by decorating L5Swagger's ConfigFactory
        // rather than writing the analyser object into config() — the latter breaks
        // `php artisan config:cache`, which eagerly var_export()s every config value.
        $this->app->bind(\L5Swagger\ConfigFactory::class, function () {
            return new class extends \L5Swagger\ConfigFactory
            {
                public function documentationConfig(?string $documentation = null): array
                {
                    $config = parent::documentationConfig($documentation);

                    $config['scanOptions']['analyser'] = new \OpenApi\Analysers\ReflectionAnalyser([
                        new \OpenApi\Analysers\AttributeAnnotationFactory(),
                        new \OpenApi\Analysers\DocBlockAnnotationFactory(),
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
            $auth = new \Illuminate\Auth\AuthManager($app);

            // Override the 'web' guard creator
            $auth->extend('no-regenerate-session', function ($app, $name, array $config) {
                $guard = new \App\Auth\NoRegenerateSessionGuard(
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

        // Audit-log impersonation start/end
        Event::listen(TakeImpersonation::class, fn ($e) => app(AuditLogService::class)
            ->logImpersonation('impersonation.start', $e->impersonator, $e->impersonated));
        Event::listen(LeaveImpersonation::class, fn ($e) => app(AuditLogService::class)
            ->logImpersonation('impersonation.end', $e->impersonator, $e->impersonated));

        // Override translator to use database-first loader
        $this->overrideTranslator();

        // Default: row actions as icon-only buttons before the data columns, on every table
        Table::configureUsing(function (Table $table): void {
            $table
                ->recordActionsPosition(RecordActionsPosition::BeforeColumns)
                ->modifyUngroupedRecordActionsUsing(fn (Action $action) => $action->iconButton());
        });
    }

    /**
     * Override the translator to use database-first translation loader.
     */
    protected function overrideTranslator(): void
    {
        // Get the existing translator to copy namespaces
        $existingTranslator = $this->app['translator'];
        $existingLoader = $existingTranslator->getLoader();

        // Create our database-aware file loader
        $fileLoader = new FileLoader(
            $this->app['files'],
            $this->app['path.lang']
        );

        // Copy all registered namespaces from existing loader
        if (method_exists($existingLoader, 'namespaces')) {
            foreach ($existingLoader->namespaces() as $namespace => $hints) {
                $fileLoader->addNamespace($namespace, $hints);
            }
        }

        $dbLoader = new DatabaseTranslationLoader($fileLoader);

        $translator = new Translator($dbLoader, $this->app['config']['app.locale']);
        $translator->setFallback($this->app['config']['app.fallback_locale']);

        $this->app->instance('translator', $translator);
    }
}
