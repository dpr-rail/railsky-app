<?php

namespace App\Providers;

use App\Translation\DatabaseTranslationLoader;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;

/**
 * Translation Service Provider
 *
 * Replaces Laravel's default file-based translation loader with a database-first loader.
 * This allows translations to be managed in the database via the SuperAdmin panel,
 * with automatic fallback to file-based translations.
 */
class TranslationServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Override the translation loader singleton
        $this->app->singleton('translation.loader', function ($app) {
            $fileLoader = new FileLoader(
                $app['files'],
                $app['path.lang']
            );

            return new DatabaseTranslationLoader($fileLoader);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // After everything is booted, replace the translator with one using our loader
        $this->app->booted(function ($app) {
            $loader = $app['translation.loader'];

            $translator = new Translator($loader, $app['config']['app.locale']);
            $translator->setFallback($app['config']['app.fallback_locale']);

            // Replace the translator instance
            $app->instance('translator', $translator);
        });
    }
}
