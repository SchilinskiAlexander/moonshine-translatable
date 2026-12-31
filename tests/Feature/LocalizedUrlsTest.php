<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use SchilinskiAlexander\MoonShineTranslatable\Support\LocalizedUrls;
use Spatie\Translatable\HasTranslations;

/*
 * Absolute Adressen: Der Testclient baut relative Adressen mit url() aus der vorherigen
 * Anfrage, die nach einer Anfrage mit Sprachpräfix noch dessen Basis-URL trägt.
 */
beforeEach(function (): void {
    config([
        'app.active_locales' => ['de', 'en', 'ru'],
        'moonshine-translatable.url_prefixes' => true,
    ]);

    Route::middleware('web')->group(function (): void {
        Route::get('leistungen', fn () => implode('|', [
            app()->getLocale(),
            route('test.show', ['slug' => 'x']),
            url('kontakt'),
            request()->url(),
            asset('build/app.css'),
        ]))->name('test.index');
        Route::get('leistungen/{slug}', fn (string $slug) => $slug)->name('test.show');
        Route::get('sprachen', fn () => view('moonshine-translatable::alternates')->render()
            .view('moonshine-translatable::switcher')->render());
    });
});

it('nutzt die Hauptsprache ohne Präfix', function (): void {
    $this->get('http://localhost/leistungen')->assertOk()->assertSee(implode('|', [
        'de',
        url('leistungen/x'),
        url('kontakt'),
        url('leistungen'),
        url('build/app.css'),
    ]));
});

it('setzt Sprache und Präfix für weitere Sprachen, Assets ohne Präfix', function (): void {
    $root = rtrim(url('/'), '/');

    $this->get('http://localhost/en/leistungen')->assertOk()->assertSee(implode('|', [
        'en',
        $root.'/en/leistungen/x',
        $root.'/en/kontakt',
        $root.'/en/leistungen',
        $root.'/build/app.css',
    ]));

    $this->get('http://localhost/ru/leistungen/abc')->assertOk()->assertSee('abc');
});

it('zeigt unter dem bloßen Präfix die Startseite der Sprache', function (): void {
    Route::middleware('web')->get('/', fn () => 'start '.app()->getLocale());

    $this->get('http://localhost/en')->assertOk()->assertSee('start en');
    $this->get('http://localhost/ru/?a=1')->assertOk()->assertSee('start ru');
});

it('leitet das Präfix der Hauptsprache dauerhaft um', function (): void {
    $this->get('http://localhost/de/leistungen?seite=2')->assertRedirect(url('leistungen').'?seite=2')->assertStatus(301);
});

it('ignoriert unbekannte und inaktive Sprachen', function (): void {
    config(['app.active_locales' => ['de', 'en']]);

    $this->get('http://localhost/ru/leistungen')->assertNotFound();
});

it('ändert nichts, solange die Funktion ausgeschaltet ist', function (): void {
    config(['moonshine-translatable.url_prefixes' => false]);

    $this->get('http://localhost/en/leistungen')->assertNotFound();
    $this->get('http://localhost/leistungen')->assertOk();
});

it('gibt hreflang-Verweise und Sprachauswahl für die aktuelle Seite aus', function (): void {
    $root = rtrim(url('/'), '/');

    $this->get('http://localhost/en/sprachen')
        ->assertOk()
        ->assertSee('<link rel="alternate" hreflang="de" href="'.$root.'/sprachen">', false)
        ->assertSee('<link rel="alternate" hreflang="ru" href="'.$root.'/ru/sprachen">', false)
        ->assertSee('<link rel="alternate" hreflang="x-default" href="'.$root.'/sprachen">', false)
        ->assertSee('<span aria-current="true" lang="en">English</span>', false)
        ->assertSee('href="'.$root.'/ru/sprachen"', false);
});

it('nimmt für Models deren Adresse je Sprache und lässt fehlende Übersetzungen weg', function (): void {
    $model = new class extends Model
    {
        use HasTranslations;

        /** @var list<string> */
        public array $translatable = ['slug'];

        public function url(?string $locale = null): string
        {
            return route('test.show', ['slug' => (string) $this->getTranslation('slug', $locale ?? app()->getLocale())]);
        }
    };
    $model->setTranslations('slug', ['de' => 'beratung', 'en' => 'consulting']);
    $root = rtrim(url('/'), '/');

    expect(app(LocalizedUrls::class)->alternates($model))->toBe([
        'de' => $root.'/leistungen/beratung',
        'en' => $root.'/en/leistungen/consulting',
    ]);
});
