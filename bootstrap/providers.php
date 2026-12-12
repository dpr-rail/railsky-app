<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\TranslationServiceProvider;

return [
    AppServiceProvider::class,
    TranslationServiceProvider::class,
    AdminPanelProvider::class,
];
