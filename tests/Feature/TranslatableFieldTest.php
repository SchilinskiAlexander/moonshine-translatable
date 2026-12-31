<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;
use SchilinskiAlexander\MoonShineTranslatable\Tests\Fixtures\Post;

beforeEach(function (): void {
    Schema::create('posts', function (Blueprint $table): void {
        $table->id();
        $table->json('title')->nullable();
        $table->timestamps();
    });

    config(['app.active_locales' => ['de', 'en'], 'app.fallback_locale' => 'de']);
});

it('füllt alle Übersetzungen aus dem Model', function (): void {
    $post = Post::create(['title' => ['de' => 'Hallo', 'en' => 'Hello']]);

    $field = Translatable::make('Titel', 'title')->fillCast($post, null);

    expect($field->getTranslations())->toBe(['de' => 'Hallo', 'en' => 'Hello']);
});

it('zeigt in der Vorschau die aktuelle Sprache mit Fallback', function (): void {
    $post = Post::create(['title' => ['de' => 'Hallo']]);

    app()->setLocale('en');
    $field = Translatable::make('Titel', 'title')->fillCast($post, null);

    expect((string) $field->preview())->toBe('Hallo');
});

it('rendert je Sprache eine Eingabe mit eigenem Namen als Tabs', function (): void {
    $post = Post::create(['title' => ['de' => 'Hallo', 'en' => 'Hello']]);

    $html = (string) Translatable::make('Titel', 'title')->required()->fillCast($post, null)->render();

    expect($html)
        ->toContain('name="title[de]"')
        ->toContain('name="title[en]"')
        ->toContain('value="Hallo"')
        ->toContain('value="Hello"')
        ->toContain('Deutsch')
        ->toContain('English')
        ->toContain('tabs');
});

it('gibt in Repeatern jeder Sprache die Angaben für die Zeilennummern mit', function (): void {
    $field = Translatable::make('Titel', 'title')
        ->setNameAttribute('fields[${index0}][title]')
        ->iterableAttributes();

    expect((string) $field->fillCast(new Post, null)->render())
        ->toContain('data-name="fields[${index0}][title][de]"')
        ->toContain('data-name="fields[${index0}][title][en]"')
        ->toContain('data-level="0"');
});

it('rendert bei nur einer Sprache keine Tabs', function (): void {
    config(['app.active_locales' => ['de']]);

    $html = (string) Translatable::make('Titel', 'title')->fillCast(new Post, null)->render();

    expect($html)
        ->toContain('name="title[de]"')
        ->not->toContain('name="title[en]"')
        ->not->toContain('tabs-list');
});

it('kann ein Textarea je Sprache verwenden', function (): void {
    $html = (string) Translatable::make('Text', 'title')
        ->field(Textarea::make('Text', 'title'))
        ->fillCast(new Post, null)
        ->render();

    expect($html)->toContain('<textarea')->toContain('name="title[de]"');
});

it('setzt gefüllte Sprachen und entfernt geleerte beim Speichern', function (): void {
    $post = Post::create(['title' => ['de' => 'Alt', 'en' => 'Old', 'ru' => 'Старый']]);

    request()->merge(['title' => ['de' => 'Neu', 'en' => '']]);

    $field = Translatable::make('Titel', 'title');
    $field->apply(static fn (mixed $item): mixed => $item, $post);
    $post->save();

    expect($post->fresh()->getTranslations('title'))->toBe(['de' => 'Neu', 'ru' => 'Старый']);
});

it('speichert einzeilige Texte mit & unverändert, auch nach mehrmaligem Speichern', function (): void {
    $text = 'Rock & Pop "24/7" <3';
    $post = Post::create(['title' => ['de' => $text]]);

    foreach ([1, 2] as $run) {
        $html = (string) Translatable::make('Titel', 'title')->fillCast($post, null)->render();
        preg_match('#<input[^>]*name="title\[de\]"[^>]*>#s', $html, $input);
        preg_match('#\svalue="([^"]*)"#', $input[0] ?? '', $match);

        expect($match[1] ?? '')->toContain('&amp;')->toContain('&lt;3');
        request()->merge(['title' => ['de' => html_entity_decode($match[1], ENT_QUOTES)]]);

        Translatable::make('Titel', 'title')->apply(static fn (mixed $item): mixed => $item, $post);
        $post->save();

        expect($post->refresh()->getTranslation('title', 'de'))->toBe($text);
    }

    expect((string) Translatable::make('Titel', 'title')->fillCast($post, null)->preview())
        ->toBe('Rock &amp; Pop &quot;24/7&quot; &lt;3');
});

it('maskiert beim Speichern, wenn das eigene Eingabefeld es verlangt', function (): void {
    $post = new Post;

    request()->merge(['title' => ['de' => '<b>Fett</b>']]);

    Translatable::make('Titel', 'title')
        ->field(Text::make('Titel', 'title')->escapeOnApply())
        ->apply(static fn (mixed $item): mixed => $item, $post);

    expect($post->getTranslation('title', 'de'))->toBe('&lt;b&gt;Fett&lt;/b&gt;');
});

it('speichert mehrzeilige Texte mit HTML unverändert, auch nach mehrmaligem Speichern', function (): void {
    $text = "<p>Rock & Pop<br>\n\"24/7\"</p>\n\n**fett**";
    $post = Post::create(['title' => ['de' => $text]]);

    foreach ([1, 2] as $run) {
        $html = (string) Translatable::make('Text', 'title')->textarea()->fillCast($post, null)->render();
        preg_match('#<textarea[^>]*name="title\[de\]"[^>]*>(.*?)</textarea>#s', $html, $match);

        // Im Formular bleibt der Text maskiert, der Browser sendet ihn wieder im Original.
        expect($match[1] ?? '')->toContain('&lt;p&gt;')->not->toContain('<p>');
        request()->merge(['title' => ['de' => trim(html_entity_decode($match[1], ENT_QUOTES))]]);

        Translatable::make('Text', 'title')->textarea()->apply(static fn (mixed $item): mixed => $item, $post);
        $post->save();

        expect($post->refresh()->getTranslation('title', 'de'))->toBe($text);
    }
});

it('maskiert HTML aus mehrzeiligen Texten in der Vorschau', function (): void {
    $post = Post::create(['title' => ['de' => '<b>Fett</b>']]);

    expect((string) Translatable::make('Text', 'title')->textarea()->fillCast($post, null)->preview())
        ->toBe('&lt;b&gt;Fett&lt;/b&gt;');
});
