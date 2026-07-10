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
 * This allows translations to be managed in the database via the Admin panel,
 * with automatic fallback to file-based translations.
 */
class TranslationServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * The override is applied in boot(), not register(): Laravel's own
     * Illuminate\Translation\TranslationServiceProvider is a framework provider that
     * registers after user providers, so a register()-time override here would be
     * clobbered before boot() ever runs.
     */
    public function boot(): void
    {
        $this->app->singleton('translation.loader', function ($app) {
            $fileLoader = new FileLoader(
                $app['files'],
                $app['path.lang']
            );

            return new DatabaseTranslationLoader($fileLoader);
        });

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
