<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineTranslatable\Support;

/**
 * Zentrale Auskunft über die gepflegten Sprachen.
 */
final class Locales
{
    /**
     * Aktive Sprachen, Hauptsprache immer an erster Stelle.
     *
     * @return list<string>
     */
    public static function active(): array
    {
        /** @var array<int, string>|string|null $configured */
        $configured = config('moonshine-translatable.locales')
            ?? config('app.active_locales')
            ?? [config('app.locale')];

        $locales = \is_string($configured) ? explode(',', $configured) : $configured;
        $locales = array_values(array_unique(array_filter(array_map(
            static fn (mixed $locale): string => trim((string) $locale),
            $locales,
        ))));

        $default = self::default();

        return array_values(array_unique([$default, ...$locales]));
    }

    public static function default(): string
    {
        /** @var string|null $default */
        $default = config('moonshine-translatable.default') ?? config('app.fallback_locale') ?? config('app.locale');

        return (string) $default;
    }

    public static function isMultilingual(): bool
    {
        return \count(self::active()) > 1;
    }

    public static function label(string $locale): string
    {
        /** @var array<string, string> $labels */
        $labels = config('moonshine-translatable.labels', []);

        return $labels[$locale] ?? strtoupper($locale);
    }

    /**
     * Validierungsregeln für ein übersetzbares Feld: Hauptsprache mit
     * `$defaultRules`, alle weiteren aktiven Sprachen mit `$otherRules`.
     *
     * @param  array<int, mixed>  $defaultRules
     * @param  array<int, mixed>|null  $otherRules  null = wie Hauptsprache, aber `nullable` statt `required`
     * @return array<string, array<int, mixed>>
     */
    public static function rules(string $column, array $defaultRules = ['required', 'string'], ?array $otherRules = null): array
    {
        $otherRules ??= [
            'nullable',
            ...array_values(array_filter($defaultRules, static fn (mixed $rule): bool => ! \in_array($rule, ['required', 'nullable'], true))),
        ];

        $rules = [$column => ['array']];

        foreach (self::active() as $locale) {
            $rules["{$column}.{$locale}"] = $locale === self::default() ? $defaultRules : $otherRules;
        }

        return $rules;
    }
}
