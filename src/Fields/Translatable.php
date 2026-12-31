<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineTranslatable\Fields;

use Closure;
use Illuminate\Database\Eloquent\Model;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\UI\Components\Tabs;
use MoonShine\UI\Components\Tabs\Tab;
use MoonShine\UI\Contracts\DefaultValueTypes\CanBeArray;
use MoonShine\UI\Contracts\HasEscapedValueContract;
use MoonShine\UI\Fields\Field;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;
use Spatie\Translatable\HasTranslations;

/**
 * Feld für mehrsprachige Inhalte (spatie/laravel-translatable).
 *
 * Zeigt je aktiver Sprache eine Eingabe, bei mehreren Sprachen als Tabs.
 * Der Wert ist ein Array `['de' => '…', 'en' => '…']`.
 *
 * @method static static make(Closure|string|null $label = null, ?string $column = null, ?Closure $formatted = null)
 */
class Translatable extends Field implements CanBeArray
{
    protected string $view = 'moonshine-translatable::fields.translatable';

    protected ?FieldContract $field = null;

    /**
     * Eingabefeld, das je Sprache verwendet wird (Standard: Text).
     */
    public function field(FieldContract $field): static
    {
        $this->field = $field;

        return $this;
    }

    /**
     * Mehrzeilige Eingabe je Sprache.
     *
     * Der Text wird unverändert gespeichert, damit HTML und Markdown erhalten bleiben
     * (MoonShine würde ihn sonst bei jedem Speichern erneut maskieren). Eingabe und
     * Vorschau im Admin bleiben maskiert. Wer den Text ausgibt, maskiert ihn selbst,
     * z. B. mit `{{ }}`, oder erlaubt HTML bewusst.
     */
    public function textarea(): static
    {
        return $this->field(
            Textarea::make($this->getLabel(), $this->getColumn())->escapeOnApply(static fn (): bool => false),
        );
    }

    /**
     * Ohne eigenes Eingabefeld gilt wie bei `textarea()`: Der Text wird unverändert
     * gespeichert (z. B. „Rock & Pop“) und erst bei der Ausgabe maskiert.
     */
    public function getField(): FieldContract
    {
        return $this->field ??= Text::make($this->getLabel(), $this->getColumn())
            ->escapeOnApply(static fn (): bool => false);
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    protected function prepareFill(array $raw = [], ?DataWrapperContract $casted = null): mixed
    {
        if ($this->isFillChanged()) {
            return parent::prepareFill($raw, $casted);
        }

        $original = $casted?->getOriginal();

        if ($original instanceof Model && self::usesTranslations($original)
            && method_exists($original, 'isTranslatableAttribute') && method_exists($original, 'getTranslations')) {
            return $original->isTranslatableAttribute($this->getColumn())
                ? $original->getTranslations($this->getColumn())
                : parent::prepareFill($raw, $casted);
        }

        return $this->normalize(parent::prepareFill($raw, $casted));
    }

    private static function usesTranslations(Model $model): bool
    {
        return \in_array(HasTranslations::class, class_uses_recursive($model), true);
    }

    /**
     * @return array<string, string>
     */
    public function getTranslations(): array
    {
        return $this->normalize($this->toValue());
    }

    /**
     * @return array<string, string>
     */
    private function normalize(mixed $value): array
    {
        if (\is_string($value)) {
            $decoded = json_decode($value, true);
            $value = \is_array($decoded) ? $decoded : [Locales::default() => $value];
        }

        if (! \is_array($value)) {
            return [];
        }

        $result = [];

        foreach ($value as $locale => $text) {
            if (\is_string($locale) && (\is_scalar($text) || $text === null)) {
                $result[$locale] = (string) $text;
            }
        }

        return $result;
    }

    protected function resolvePreview(): string
    {
        $translations = $this->getTranslations();

        $text = $translations[app()->getLocale()] ?? $translations[Locales::default()] ?? (string) reset($translations);

        return $this->getField() instanceof HasEscapedValueContract && ! $this->getField()->isUnescape()
            ? htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            : $text;
    }

    protected function prepareRequestValue(mixed $value): mixed
    {
        $values = $this->normalize($value);
        $field = $this->getField();

        if ($field instanceof HasEscapedValueContract && method_exists($field, 'isUnescapeOnApply') && ! $field->isUnescapeOnApply()) {
            $values = array_map(
                static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                $values,
            );
        }

        return $values;
    }

    /**
     * Setzt gefüllte Sprachen und entfernt geleerte, damit der Fallback greift.
     *
     * Innerhalb eines Elternfelds (z. B. RelationRepeater) liest MoonShine den
     * Wert danach mit `data_get($model, spalte)` aus. Bei übersetzbaren Models
     * liefert das nur die aktuelle Sprache, deshalb wird dort ein Array mit
     * allen Sprachen zurückgegeben (geleerte als null).
     */
    protected function resolveOnApply(): ?Closure
    {
        return function (mixed $item): mixed {
            if (! $this->hasRequestValue()) {
                return $item;
            }

            /** @var array<string, string> $values */
            $values = $this->getRequestValue() ?: [];
            $column = $this->getColumn();

            if ($item instanceof Model && self::usesTranslations($item)
                && method_exists($item, 'setTranslation') && method_exists($item, 'forgetTranslation')
                && method_exists($item, 'getTranslations')) {
                foreach (Locales::active() as $locale) {
                    $text = $values[$locale] ?? '';

                    if (trim($text) === '') {
                        $item->forgetTranslation($column, $locale);
                    } else {
                        $item->setTranslation($column, $locale, $text);
                    }
                }

                if ($this->hasParent()) {
                    return [$column => [
                        ...array_fill_keys(Locales::active(), null),
                        ...$item->getTranslations($column),
                    ]];
                }

                return $item;
            }

            data_set($item, $column, array_filter($values, static fn (string $text): bool => trim($text) !== ''));

            return $item;
        };
    }

    /**
     * Eingabefeld für eine Sprache, mit Name `spalte[locale]` und passendem Wert.
     */
    public function getLocaleField(string $locale): FieldContract
    {
        $translations = $this->getTranslations();
        $field = clone $this->getField();

        $field
            ->setNameAttribute("{$this->getNameAttribute()}[{$locale}]")
            ->setId("{$this->getNameAttribute()}_{$locale}")
            ->customAttributes(['lang' => $locale])
            ->withoutWrapper()
            ->setValue($translations[$locale] ?? '');

        // In Repeatern nummeriert MoonShine die Zeilen im Browser anhand dieser Attribute.
        // Ohne sie bliebe der Platzhalter `${index0}` im Namen stehen.
        if ($this->getAttribute('data-name') !== null) {
            $field->customAttributes([
                'data-name' => "{$this->getAttribute('data-name')}[{$locale}]",
                'data-column' => $locale,
                'data-level' => $this->getAttribute('data-level'),
            ]);
        }

        if ($locale === Locales::default() && $this->getAttribute('required')) {
            $field->required();
        }

        return $field;
    }

    /**
     * @return array<string, mixed>
     */
    protected function viewData(): array
    {
        $locales = Locales::active();

        if (\count($locales) === 1) {
            return ['content' => (string) $this->getLocaleField($locales[0])];
        }

        $tabs = array_map(
            fn (string $locale): Tab => Tab::make(Locales::label($locale), [$this->getLocaleField($locale)]),
            $locales,
        );

        return ['content' => (string) Tabs::make($tabs)];
    }
}
