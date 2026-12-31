<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineTranslatable\Providers;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use SchilinskiAlexander\MoonShineTranslatable\Http\Middleware\SetLocaleFromUrl;
use SchilinskiAlexander\MoonShineTranslatable\Support\LocalizedUrls;

final class TranslatableServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/moonshine-translatable.php', 'moonshine-translatable');

        // Zustand je Anfrage (Basis-URL ohne Sprachpräfix).
        $this->app->scoped(LocalizedUrls::class);
    }

    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'moonshine-translatable');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'moonshine-translatable');

        // Sprachpräfixe in Adressen (nur wirksam mit `url_prefixes` = true). Global und vor dem
        // Routing, damit die Routen den Pfad ohne Präfix sehen.
        $kernel = $this->app->make(Kernel::class);

        // Der Vertrag kennt prependMiddleware() nicht, die Laravel-Kernel schon.
        if (method_exists($kernel, 'prependMiddleware')) { // @phpstan-ignore function.alreadyNarrowedType
            $kernel->prependMiddleware(SetLocaleFromUrl::class);
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/moonshine-translatable.php' => config_path('moonshine-translatable.php'),
            ], 'moonshine-translatable-config');

            $this->publishes([
                __DIR__.'/../../lang' => $this->app->langPath('vendor/moonshine-translatable'),
            ], 'moonshine-translatable-lang');

            $this->publishes([
                __DIR__.'/../../resources/views' => resource_path('views/vendor/moonshine-translatable'),
            ], 'moonshine-translatable-views');
        }

        $core->resources([
            // MoonShine-Resources dieses Plugins hier registrieren.
        ]);
    }
}
