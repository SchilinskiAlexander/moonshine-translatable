<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;

it('nutzt die aktiven Sprachen der App mit Hauptsprache zuerst', function (): void {
    config(['app.active_locales' => ['en', 'de'], 'app.fallback_locale' => 'de']);

    expect(Locales::active())->toBe(['de', 'en'])
        ->and(Locales::default())->toBe('de')
        ->and(Locales::isMultilingual())->toBeTrue();
});

it('akzeptiert eine kommagetrennte Liste', function (): void {
    config(['moonshine-translatable.locales' => 'de, ru']);

    expect(Locales::active())->toBe(['de', 'ru']);
});

it('fällt ohne Konfiguration auf die App-Sprache zurück', function (): void {
    config(['app.active_locales' => null]);

    expect(Locales::active())->toBe(['de'])
        ->and(Locales::isMultilingual())->toBeFalse();
});

it('liefert Anzeigenamen der Sprachen', function (): void {
    expect(Locales::label('ru'))->toBe('Русский')
        ->and(Locales::label('fr'))->toBe('FR');
});

it('erzeugt Validierungsregeln je Sprache', function (): void {
    config(['app.active_locales' => ['de', 'en']]);

    expect(Locales::rules('title', ['required', 'string', 'max:255']))->toBe([
        'title' => ['array'],
        'title.de' => ['required', 'string', 'max:255'],
        'title.en' => ['nullable', 'string', 'max:255'],
    ]);
});
