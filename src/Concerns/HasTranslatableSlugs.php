<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineTranslatable\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Erzeugt fehlende Slugs je Sprache aus einem Quellfeld und hält sie eindeutig.
 *
 * Voraussetzung: Das Model nutzt `Spatie\Translatable\HasTranslations`,
 * Quell- und Slug-Feld sind übersetzbar.
 *
 * @mixin Model
 */
trait HasTranslatableSlugs
{
    public static function bootHasTranslatableSlugs(): void
    {
        static::saving(static function (Model $model): void {
            if (method_exists($model, 'fillMissingSlugs')) {
                $model->fillMissingSlugs();
            }
        });
    }

    /**
     * Feld, aus dem der Slug erzeugt wird.
     */
    public function slugSource(): string
    {
        return 'name';
    }

    public function slugColumn(): string
    {
        return 'slug';
    }

    /**
     * Bereich, in dem ein Slug eindeutig sein muss. Standard: ganze Tabelle.
     *
     * @param  Builder<covariant Model>  $query
     * @return Builder<covariant Model>
     */
    public function slugScope(Builder $query): Builder
    {
        return $query;
    }

    public function fillMissingSlugs(): void
    {
        $sources = $this->getTranslations($this->slugSource());
        $column = $this->slugColumn();

        foreach ($sources as $locale => $text) {
            $current = trim((string) $this->getTranslation($column, $locale, false));

            // Vorhandene Slugs bleiben unverändert (z. B. „demo_snowflake“ aus WordPress),
            // nur fehlende werden aus dem Namen erzeugt.
            $base = $current !== '' ? $current : Str::slug((string) $text, '-', $locale);

            if ($base === '') {
                continue;
            }

            $this->setTranslation($column, $locale, $this->uniqueSlug($base, $locale));
        }
    }

    private function uniqueSlug(string $base, string $locale): string
    {
        $column = $this->slugColumn();
        $slug = $base;
        $suffix = 2;

        while ($this->slugScope(static::query())
            ->where("{$column}->{$locale}", $slug)
            ->when($this->exists, fn (Builder $query) => $query->whereKeyNot($this->getKey()))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
