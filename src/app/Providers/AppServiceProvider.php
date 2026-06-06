<?php

namespace App\Providers;

use App\Auth\TenantUserProvider;
use App\Models\Employee;
use App\Models\EmployeeActionPlanTask;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\InfElement;
use App\Models\InfLevelCrossing;
use App\Models\InfLine;
use App\Models\InfTrainPathOrder;
use App\Models\ModuleFeatureResourceAccess;
use App\Models\SubscriptionItem;
use App\Models\Tenant;
use App\Models\Translation;
use App\Observers\EmployeeAccessControlObserver;
use App\Observers\EmployeeActionPlanTaskObserver;
use App\Observers\EmployeeMonitoringEventExecutionObserver;
use App\Observers\InfElementObserver;
use App\Observers\InfLevelCrossingObserver;
use App\Observers\InfLineObserver;
use App\Observers\InfTrainPathOrderObserver;
use App\Observers\ModuleFeatureResourceAccessObserver;
use App\Observers\SubscriptionItemObserver;
use App\Observers\TenantObserver;
use App\Observers\TranslationObserver;
use App\Services\InfLineAccessService;
use App\Translation\DatabaseTranslationLoader;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register infrastructure and personnel subdirectory migrations for auto-discovery
        $this->loadMigrationsFrom([
            database_path('migrations/infrastructure'),
            database_path('migrations/personnel'),
        ]);

        // Register InfLineAccessService as singleton
        $this->app->singleton(InfLineAccessService::class);

        // Register custom session driver EARLY in register phase
        $this->app->resolving('session', function ($session) {
            $session->extend('central-database', function ($app) {
                $connection = $app['db']->connection('pgsql');
                $table = $app['config']['session.table'];
                $minutes = $app['config']['session.lifetime'];

                return new \App\Session\CentralDatabaseSessionHandler(
                    $connection,
                    $table,
                    $minutes,
                    $app
                );
            });
        });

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
        // Register custom tenant-aware user provider
        Auth::provider('tenant-eloquent', function ($app, array $config) {
            return new TenantUserProvider($app['hash'], $config['model']);
        });

        // Register observers
        InfElement::observe(InfElementObserver::class);
        InfLevelCrossing::observe(InfLevelCrossingObserver::class);
        InfLine::observe(InfLineObserver::class);
        Tenant::observe(TenantObserver::class);
        SubscriptionItem::observe(SubscriptionItemObserver::class);
        ModuleFeatureResourceAccess::observe(ModuleFeatureResourceAccessObserver::class);
        Employee::observe(EmployeeAccessControlObserver::class);
        EmployeeMonitoringEventExecution::observe(EmployeeMonitoringEventExecutionObserver::class);
        EmployeeActionPlanTask::observe(EmployeeActionPlanTaskObserver::class);
        Translation::observe(TranslationObserver::class);
        InfTrainPathOrder::observe(InfTrainPathOrderObserver::class);

        // Override translator to use database-first loader
        $this->overrideTranslator();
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
