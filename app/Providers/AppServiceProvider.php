<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\SubscriptionItem;
use App\Observers\SubscriptionItemObserver;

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
    }
}
