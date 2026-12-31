<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineTranslatable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * Test-Model mit übersetzbarem Titel.
 */
final class Post extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['title'];

    protected $guarded = [];
}
