<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineTranslatable\Tests;

use Illuminate\Foundation\Application;
use MoonShine\Laravel\Providers\MoonShineServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use SchilinskiAlexander\MoonShineTranslatable\Providers\TranslatableServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            MoonShineServiceProvider::class,
            TranslatableServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.locale', 'de');
        $app['config']->set('app.fallback_locale', 'de');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('t', 32)));
    }
}
