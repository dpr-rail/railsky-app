<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\SubscriptionItem;
use App\Models\ModuleFeatureResourceAccess;
use App\Models\Employee;
use App\Models\EmployeeMonitoringEventExecution;
use App\Observers\SubscriptionItemObserver;
use App\Observers\ModuleFeatureResourceAccessObserver;
use App\Observers\EmployeeAccessControlObserver;
use App\Observers\EmployeeMonitoringEventExecutionObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register observers
        SubscriptionItem::observe(SubscriptionItemObserver::class);
        ModuleFeatureResourceAccess::observe(ModuleFeatureResourceAccessObserver::class);
        Employee::observe(EmployeeAccessControlObserver::class);
        EmployeeMonitoringEventExecution::observe(EmployeeMonitoringEventExecutionObserver::class);
    }
}
