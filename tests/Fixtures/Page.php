<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineTranslatable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use SchilinskiAlexander\MoonShineTranslatable\Concerns\HasTranslatableSlugs;
use Spatie\Translatable\HasTranslations;

/**
 * Test-Model mit übersetzbarem Namen und Slug.
 */
final class Page extends Model
{
    use HasTranslatableSlugs;
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name', 'slug'];

    protected $guarded = [];
}
