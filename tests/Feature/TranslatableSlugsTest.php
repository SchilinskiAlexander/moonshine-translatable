<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use SchilinskiAlexander\MoonShineTranslatable\Tests\Fixtures\Page;

beforeEach(function (): void {
    Schema::create('pages', function (Blueprint $table): void {
        $table->id();
        $table->json('name');
        $table->json('slug')->nullable();
        $table->timestamps();
    });
});

it('erzeugt fehlende Slugs je Sprache mit Umlauten und Kyrillisch', function (): void {
    $page = Page::create(['name' => ['de' => 'Grüße zum Frühling', 'ru' => 'Весна']]);

    expect($page->getTranslation('slug', 'de'))->toBe('gruesse-zum-fruehling')
        ->and($page->getTranslation('slug', 'ru'))->toBe('vesna');
});

it('behält einen manuell gesetzten Slug', function (): void {
    $page = Page::create(['name' => ['de' => 'Weihnachten'], 'slug' => ['de' => 'x-mas']]);

    expect($page->getTranslation('slug', 'de'))->toBe('x-mas');
});

it('behält vorhandene Slugs mit Unterstrich unverändert (WordPress-Import)', function (): void {
    $page = Page::create(['name' => ['de' => 'Demo_Snowflake'], 'slug' => ['de' => 'demo_snowflake']]);

    expect($page->getTranslation('slug', 'de'))->toBe('demo_snowflake');
});

it('macht Slugs je Sprache eindeutig', function (): void {
    Page::create(['name' => ['de' => 'Alltag Designs']]);
    $second = Page::create(['name' => ['de' => 'Alltag Designs']]);
    $third = Page::create(['name' => ['de' => 'Alltag Designs']]);

    expect($second->getTranslation('slug', 'de'))->toBe('alltag-designs-2')
        ->and($third->getTranslation('slug', 'de'))->toBe('alltag-designs-3');
});

it('ändert den eigenen Slug beim erneuten Speichern nicht', function (): void {
    $page = Page::create(['name' => ['de' => 'Ostern']]);
    $page->update(['name' => ['de' => 'Ostern 2027']]);

    expect($page->fresh()->getTranslation('slug', 'de'))->toBe('ostern');
});
