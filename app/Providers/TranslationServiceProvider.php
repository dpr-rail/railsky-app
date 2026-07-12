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
     *
     * Both 'translation.loader' and 'translator' are rebound via singleton() rather
     * than constructing a Translator eagerly and force-injecting it with
     * $app->instance(). instance() bypasses the container's afterResolvingCallbacks
     * mechanism, which is exactly what every Filament package (and any other package)
     * uses via ServiceProvider::loadTranslationsFrom() to register its own translation
     * namespaces (e.g. 'filament-panels::', 'filament-forms::') — those calls are
     * queued as afterResolving('translator', ...) callbacks and normally replay the
     * first time something actually resolves 'translator' via the container. Using
     * instance() here previously skipped that replay entirely, silently breaking every
     * package-registered translation namespace (Filament's login page, table controls,
     * etc. all fell back to raw untranslated keys). A plain singleton() rebind lets the
     * container's normal resolve() flow fire those callbacks correctly on first use.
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

        $this->app->singleton('translator', function ($app) {
            $translator = new Translator($app['translation.loader'], $app['config']['app.locale']);
            $translator->setFallback($app['config']['app.fallback_locale']);

            return $translator;
        });
    }
}
