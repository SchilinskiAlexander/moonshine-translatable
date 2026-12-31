# moonshine-translatable

[English](README.md) | **Deutsch** | [Русский](README.ru.md)

Mehrsprachige Inhalte für [MoonShine](https://getmoonshine.app) v5 (Laravel 13) auf Basis von
[spatie/laravel-translatable](https://github.com/spatie/laravel-translatable).

![moonshine-translatable: Bildschirmfoto 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-translatable/main/docs/images/translatable.png)

## Funktionen

- Feld `Translatable`: je aktiver Sprache eine Eingabe, bei mehreren Sprachen als Tabs, bei nur einer Sprache ohne Tabs.
- Beliebiges Eingabefeld je Sprache (Standard `Text`, z. B. `Textarea`).
- Geleerte Sprachen werden beim Speichern entfernt, damit der Fallback auf die Hauptsprache greift.
- Vorschau in Listen zeigt die aktuelle Sprache, sonst die Hauptsprache.
- Trait `HasTranslatableSlugs`: erzeugt fehlende Slugs je Sprache aus dem Namen (Umlaute, Kyrillisch) und hält sie eindeutig.
- Helfer `Locales` für aktive Sprachen, Hauptsprache, Anzeigenamen und Validierungsregeln.
- Optional: Sprachpräfixe in Adressen (`/en/…`, `/ru/…`), Sprachauswahl und hreflang-Verweise.

## Installation

```bash
composer require schilinskialexander/moonshine-translatable
```

Der ServiceProvider wird automatisch erkannt.

## Konfiguration

Standardmäßig gelten die Sprachen der App:

- aktive Sprachen: `config('app.active_locales')`, ersatzweise `config('app.locale')`
- Hauptsprache: `config('app.fallback_locale')`

Abweichend einstellbar nach `php artisan vendor:publish --tag=moonshine-translatable-config`
in `config/moonshine-translatable.php` (`locales`, `default`, `labels`).

## Verwendung

Model:

```php
use Spatie\Translatable\HasTranslations;

class Product extends Model
{
    use HasTranslations;

    public array $translatable = ['name', 'description'];
}
```

Die Spalten sind JSON-Spalten (`$table->json('name')`).

MoonShine-Resource:

```php
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;

protected function formFields(): iterable
{
    return [
        Translatable::make('Name', 'name')->required(),
        Translatable::make('Beschreibung', 'description')->textarea(),
    ];
}

protected function rules(mixed $item): array
{
    return [
        ...Locales::rules('name', ['required', 'string', 'max:255']),
        ...Locales::rules('description', ['nullable', 'string']),
    ];
}
```

`Locales::rules()` erzeugt Regeln für `name.de` (Hauptsprache) und für alle weiteren aktiven Sprachen
(dort automatisch `nullable` statt `required`).

### Slugs automatisch erzeugen

```php
use SchilinskiAlexander\MoonShineTranslatable\Concerns\HasTranslatableSlugs;

class Product extends Model
{
    use HasTranslations;
    use HasTranslatableSlugs;

    public array $translatable = ['name', 'slug'];
}
```

Beim Speichern bekommt jede Sprache mit Namen, aber ohne Slug einen Slug (`Grüße` → `gruesse`, `Весна` → `vesna`).
Doppelte Slugs erhalten eine Nummer (`alltag-designs-2`). Vorhandene Slugs bleiben unverändert.
Anpassbar über `slugSource()`, `slugColumn()` und `slugScope()` (Eindeutigkeit z. B. nur innerhalb einer Elternkategorie).

### Sprachpräfixe in Adressen

Mit `moonshine-translatable.url_prefixes` = `true` hat die Hauptsprache kein Präfix, jede weitere aktive
Sprache das Präfix `/{locale}` (z. B. `/en/leistungen`). `/de/…` leitet per 301 auf die Adresse ohne Präfix um.

Das Präfix wird als Basis-URL der Anfrage gesetzt. Routen anderer Plugins bleiben unverändert, `route()`,
`url()` und `request()->url()` liefern automatisch die Adresse der aktuellen Sprache. Assets (`asset()`, Vite)
bleiben ohne Präfix.

```blade
{{-- im <head> --}}
@include('moonshine-translatable::alternates', ['model' => $page ?? null])

{{-- Sprachauswahl --}}
@include('moonshine-translatable::switcher', ['model' => $page ?? null])
```

Mit Model werden dessen Adressen je Sprache verwendet (`$model->url($locale)`), Sprachen ohne Übersetzung
entfallen. Eigene Adressen in einer anderen Sprache: `app(LocalizedUrls::class)->in('en', fn () => route(…))`.

In Tests absolute Adressen verwenden (`$this->get('http://localhost/en/…')`): Der Testclient baut relative
Adressen aus der vorherigen Anfrage.

## Entwicklung

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Verwandte Pakete

| Paket | Zweck | Beziehung |
|---|---|---|
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics/blob/main/README.de.md) | Verkaufsauswertungen: Umsatz, Bestellungen, Kunden, Steuern, CSV | baut auf diesem Paket auf |
| [moonshine-b2b](https://github.com/SchilinskiAlexander/moonshine-b2b/blob/main/README.de.md) | Geschäftskunden mit manueller Freigabe für den B2B-Kanal | baut auf diesem Paket auf |
| [moonshine-commissions](https://github.com/SchilinskiAlexander/moonshine-commissions/blob/main/README.de.md) | Umsatzbeteiligung mit monatlichen Abrechnungen | baut auf diesem Paket auf |
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm/blob/main/README.de.md) | Kundenakte, Notizen, Verlauf, Segmente und Aufgaben | baut auf diesem Paket auf |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices/blob/main/README.de.md) | PDF-Rechnungen und Stornorechnungen | baut auf diesem Paket auf |
| [moonshine-legal-de](https://github.com/SchilinskiAlexander/moonshine-legal-de/blob/main/README.de.md) | Rechtstexte für deutsche Websites und Shops | baut auf diesem Paket auf |
| [moonshine-lexoffice](https://github.com/SchilinskiAlexander/moonshine-lexoffice/blob/main/README.de.md) | Überträgt Rechnungen und Käufer an Lexware Office | baut auf diesem Paket auf |
| [moonshine-order-files](https://github.com/SchilinskiAlexander/moonshine-order-files/blob/main/README.de.md) | Dateien und Korrekturabzüge an Bestellungen | baut auf diesem Paket auf |
| [moonshine-pages](https://github.com/SchilinskiAlexander/moonshine-pages/blob/main/README.de.md) | Inhaltsseiten mit Unterseiten, Vorlagen und Menü | baut auf diesem Paket auf |
| [moonshine-payments](https://github.com/SchilinskiAlexander/moonshine-payments/blob/main/README.de.md) | Zahlung per PayPal und Stripe | baut auf diesem Paket auf |
| [moonshine-portfolio](https://github.com/SchilinskiAlexander/moonshine-portfolio/blob/main/README.de.md) | Portfolio mit Übersicht und Detailseiten | baut auf diesem Paket auf |
| [moonshine-product-designer](https://github.com/SchilinskiAlexander/moonshine-product-designer/blob/main/README.de.md) | Produktdesigner mit Vorlagen und Logo-Upload | baut auf diesem Paket auf |
| [moonshine-product-options](https://github.com/SchilinskiAlexander/moonshine-product-options/blob/main/README.de.md) | Personalisierungsfelder für Produkte | baut auf diesem Paket auf |
| [moonshine-quotes](https://github.com/SchilinskiAlexander/moonshine-quotes/blob/main/README.de.md) | PDF-Angebote aus dem Warenkorb | baut auf diesem Paket auf |
| [moonshine-reviews](https://github.com/SchilinskiAlexander/moonshine-reviews/blob/main/README.de.md) | Produktbewertungen nach abgeschlossener Bestellung | baut auf diesem Paket auf |
| [moonshine-seo](https://github.com/SchilinskiAlexander/moonshine-seo/blob/main/README.de.md) | Meta-Tags, Schema.org, Sitemap und Weiterleitungen | baut auf diesem Paket auf |
| [moonshine-services](https://github.com/SchilinskiAlexander/moonshine-services/blob/main/README.de.md) | Leistungen mit Übersicht und Detailseiten | baut auf diesem Paket auf |
| [moonshine-shop-channels](https://github.com/SchilinskiAlexander/moonshine-shop-channels/blob/main/README.de.md) | Verkaufskanäle (z. B. B2C und B2B) mit Zugriffsschutz | baut auf diesem Paket auf |
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.de.md) | Shop: Katalog, Warenkorb, Kasse, Bestellungen, Kundenkonto | baut auf diesem Paket auf |
| [moonshine-tier-prices](https://github.com/SchilinskiAlexander/moonshine-tier-prices/blob/main/README.de.md) | Staffelpreise und Mindestmengen | baut auf diesem Paket auf |
| [moonshine-wishlist](https://github.com/SchilinskiAlexander/moonshine-wishlist/blob/main/README.de.md) | Merkliste mit Link zum Teilen | baut auf diesem Paket auf |

Alle Pakete sind für MoonShine 5: [Übersicht auf Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Unterstützen

Wenn dir dieses Paket Zeit spart, kannst du dich über [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander) bedanken. Ich spare auf einen Segelkatamaran. ⛵

## Lizenz

MIT, siehe [LICENSE](LICENSE).
