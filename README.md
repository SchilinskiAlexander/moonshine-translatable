# moonshine-translatable

**English** | [Deutsch](README.de.md) | [Русский](README.ru.md)

Multilingual content for [MoonShine](https://getmoonshine.app) v5 (Laravel 13) based on
[spatie/laravel-translatable](https://github.com/spatie/laravel-translatable).

![moonshine-translatable: Screenshot 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-translatable/main/docs/images/translatable.png)

## Features

- `Translatable` field: one input per active language, as tabs with several languages, without tabs with only one language.
- Any input field per language (default `Text`, e.g. `Textarea`).
- Emptied languages are removed on saving so that the fallback to the main language applies.
- The preview in lists shows the current language, otherwise the main language.
- Trait `HasTranslatableSlugs`: generates missing slugs per language from the name (umlauts, Cyrillic) and keeps them unique.
- Helper `Locales` for active languages, main language, display names and validation rules.
- Optional: language prefixes in addresses (`/en/…`, `/ru/…`), language switcher and hreflang links.

## Installation

```bash
composer require schilinskialexander/moonshine-translatable
```

The service provider is detected automatically.

## Configuration

By default, the app's languages apply:

- active languages: `config('app.active_locales')`, otherwise `config('app.locale')`
- main language: `config('app.fallback_locale')`

To deviate from this, run `php artisan vendor:publish --tag=moonshine-translatable-config`
and adjust `config/moonshine-translatable.php` (`locales`, `default`, `labels`).

## Usage

Model:

```php
use Spatie\Translatable\HasTranslations;

class Product extends Model
{
    use HasTranslations;

    public array $translatable = ['name', 'description'];
}
```

The columns are JSON columns (`$table->json('name')`).

MoonShine resource:

```php
use SchilinskiAlexander\MoonShineTranslatable\Fields\Translatable;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;

protected function formFields(): iterable
{
    return [
        Translatable::make('Name', 'name')->required(),
        Translatable::make('Description', 'description')->textarea(),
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

`Locales::rules()` creates rules for `name.de` (main language) and for all other active languages
(there automatically `nullable` instead of `required`).

### Generating slugs automatically

```php
use SchilinskiAlexander\MoonShineTranslatable\Concerns\HasTranslatableSlugs;

class Product extends Model
{
    use HasTranslations;
    use HasTranslatableSlugs;

    public array $translatable = ['name', 'slug'];
}
```

On saving, every language with a name but without a slug gets a slug (`Grüße` → `gruesse`, `Весна` → `vesna`).
Duplicate slugs get a number (`alltag-designs-2`). Existing slugs stay unchanged.
Customisable via `slugSource()`, `slugColumn()` and `slugScope()` (uniqueness e.g. only within a parent category).

### Language prefixes in addresses

With `moonshine-translatable.url_prefixes` = `true`, the main language has no prefix and every other active
language has the prefix `/{locale}` (e.g. `/en/leistungen`). `/de/…` redirects with 301 to the address without a prefix.

The prefix is set as the base URL of the request. Routes of other plugins stay unchanged; `route()`,
`url()` and `request()->url()` automatically return the address in the current language. Assets (`asset()`, Vite)
stay without a prefix.

```blade
{{-- in <head> --}}
@include('moonshine-translatable::alternates', ['model' => $page ?? null])

{{-- Language switcher --}}
@include('moonshine-translatable::switcher', ['model' => $page ?? null])
```

With a model, its addresses per language are used (`$model->url($locale)`), and languages without a translation
are omitted. Your own addresses in another language: `app(LocalizedUrls::class)->in('en', fn () => route(…))`.

Use absolute addresses in tests (`$this->get('http://localhost/en/…')`): the test client builds relative
addresses from the previous request.

## Development

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Related packages

| Package | Purpose | Relation |
|---|---|---|
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics) | Sales analytics: revenue, orders, payments, products, customers, tax and CSV export | builds on this package |
| [moonshine-b2b](https://github.com/SchilinskiAlexander/moonshine-b2b) | Business customers with manual approval for the B2B channel of moonshine-shop | builds on this package |
| [moonshine-commissions](https://github.com/SchilinskiAlexander/moonshine-commissions) | Revenue sharing for MoonShine: monthly statements for a share of net sales | builds on this package |
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm) | Customer relationships: customer record, notes, timeline, tags, segments and tasks | builds on this package |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices) | PDF invoices and cancellation invoices | builds on this package |
| [moonshine-legal-de](https://github.com/SchilinskiAlexander/moonshine-legal-de) | Legal texts for German websites and shops, with checkout consents and withdrawal waiver for digital content | builds on this package |
| [moonshine-lexoffice](https://github.com/SchilinskiAlexander/moonshine-lexoffice) | Transfers paid invoices and buyers to Lexoffice (Lexware Office) automatically | builds on this package |
| [moonshine-order-files](https://github.com/SchilinskiAlexander/moonshine-order-files) | Files attached to orders with secure customer downloads | builds on this package |
| [moonshine-pages](https://github.com/SchilinskiAlexander/moonshine-pages) | Content pages with subpages, templates, home page and menu for MoonShine | builds on this package |
| [moonshine-payments](https://github.com/SchilinskiAlexander/moonshine-payments) | PayPal and Stripe payment methods | builds on this package |
| [moonshine-portfolio](https://github.com/SchilinskiAlexander/moonshine-portfolio) | Portfolio with overview, detail pages and admin for MoonShine | builds on this package |
| [moonshine-product-designer](https://github.com/SchilinskiAlexander/moonshine-product-designer) | Product designer: templates, customer designs and logo uploads | builds on this package |
| [moonshine-product-options](https://github.com/SchilinskiAlexander/moonshine-product-options) | Personalisation fields for products in moonshine-shop | builds on this package |
| [moonshine-quotes](https://github.com/SchilinskiAlexander/moonshine-quotes) | PDF quotes created from the cart, switchable per channel | builds on this package |
| [moonshine-reviews](https://github.com/SchilinskiAlexander/moonshine-reviews) | Product reviews after completed orders with notices and reminders | builds on this package |
| [moonshine-seo](https://github.com/SchilinskiAlexander/moonshine-seo) | SEO for MoonShine: meta tags, Open Graph, Schema.org, sitemap, robots.txt, redirects and 404 log | builds on this package |
| [moonshine-services](https://github.com/SchilinskiAlexander/moonshine-services) | Services with overview, detail pages and admin for MoonShine | builds on this package |
| [moonshine-shop-channels](https://github.com/SchilinskiAlexander/moonshine-shop-channels) | Sales channels (e.g. B2C and B2B) with access control and preview | builds on this package |
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop) | Shop for MoonShine: catalogue, cart, checkout, orders, promotions and customer accounts | builds on this package |
| [moonshine-tier-prices](https://github.com/SchilinskiAlexander/moonshine-tier-prices) | Tier prices and minimum quantities per product and channel | builds on this package |
| [moonshine-wishlist](https://github.com/SchilinskiAlexander/moonshine-wishlist) | Wishlist for guests and customers with share link | builds on this package |

All packages target MoonShine 5: [overview on Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Support

If this package saves you time, you can say thank you via [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). I am saving up for a sailing catamaran. ⛵

## License

MIT, see [LICENSE](LICENSE).
