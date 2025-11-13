<?php

namespace App\Providers;

use App\Auth\TenantUserProvider;
use App\Models\Employee;
use App\Models\EmployeeActionPlanTask;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\ModuleFeatureResourceAccess;
use App\Models\SubscriptionItem;
use App\Models\Tenant;
use App\Observers\EmployeeAccessControlObserver;
use App\Observers\EmployeeActionPlanTaskObserver;
use App\Observers\EmployeeMonitoringEventExecutionObserver;
use App\Observers\ModuleFeatureResourceAccessObserver;
use App\Observers\SubscriptionItemObserver;
use App\Observers\TenantObserver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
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
        Tenant::observe(TenantObserver::class);
        SubscriptionItem::observe(SubscriptionItemObserver::class);
        ModuleFeatureResourceAccess::observe(ModuleFeatureResourceAccessObserver::class);
        Employee::observe(EmployeeAccessControlObserver::class);
        EmployeeMonitoringEventExecution::observe(EmployeeMonitoringEventExecutionObserver::class);
        EmployeeActionPlanTask::observe(EmployeeActionPlanTaskObserver::class);
    }
}
