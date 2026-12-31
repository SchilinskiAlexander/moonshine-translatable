# moonshine-translatable

[English](README.md) | [Deutsch](README.de.md) | **Русский**

Многоязычный контент для [MoonShine](https://getmoonshine.app) v5 (Laravel 13) на основе
[spatie/laravel-translatable](https://github.com/spatie/laravel-translatable).

![moonshine-translatable: Снимок экрана 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-translatable/main/docs/images/translatable.png)

## Возможности

- Поле `Translatable`: отдельное поле ввода для каждого активного языка; при нескольких языках во вкладках, при одном языке без вкладок.
- Любое поле ввода для каждого языка (по умолчанию `Text`, например `Textarea`).
- Очищенные языки удаляются при сохранении, чтобы использовалось значение основного языка.
- В списках предпросмотр показывает текущий язык, а при его отсутствии основной.
- Трейт `HasTranslatableSlugs`: создает недостающие slug для каждого языка из названия (умлауты, кириллица) и обеспечивает их уникальность.
- Вспомогательный класс `Locales` для активных языков, основного языка, отображаемых названий и правил валидации.
- Опционально: языковые префиксы в адресах (`/en/…`, `/ru/…`), переключатель языка и ссылки hreflang.

## Установка

```bash
composer require schilinskialexander/moonshine-translatable
```

Сервис-провайдер обнаруживается автоматически.

## Настройка

По умолчанию используются языки приложения:

- активные языки: `config('app.active_locales')`, иначе `config('app.locale')`
- основной язык: `config('app.fallback_locale')`

Чтобы задать другие значения, выполните `php artisan vendor:publish --tag=moonshine-translatable-config`
и измените `config/moonshine-translatable.php` (`locales`, `default`, `labels`).

## Использование

Модель:

```php
use Spatie\Translatable\HasTranslations;

class Product extends Model
{
    use HasTranslations;

    public array $translatable = ['name', 'description'];
}
```

Столбцы имеют тип JSON (`$table->json('name')`).

Ресурс MoonShine:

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

`Locales::rules()` создает правила для `name.de` (основной язык) и для всех остальных активных языков
(для них автоматически `nullable` вместо `required`).

### Автоматическое создание slug

```php
use SchilinskiAlexander\MoonShineTranslatable\Concerns\HasTranslatableSlugs;

class Product extends Model
{
    use HasTranslations;
    use HasTranslatableSlugs;

    public array $translatable = ['name', 'slug'];
}
```

При сохранении каждый язык, для которого есть название, но нет slug, получает slug (`Grüße` → `gruesse`, `Весна` → `vesna`).
К повторяющимся slug добавляется номер (`alltag-designs-2`). Существующие slug не изменяются.
Поведение настраивается через `slugSource()`, `slugColumn()` и `slugScope()` (уникальность, например, только в пределах родительской категории).

### Языковые префиксы в адресах

При `moonshine-translatable.url_prefixes` = `true` основной язык не имеет префикса, а каждый другой активный
язык получает префикс `/{locale}` (например, `/en/leistungen`). `/de/…` перенаправляет с кодом 301 на адрес без префикса.

Префикс устанавливается как базовый URL запроса. Маршруты других плагинов не изменяются; `route()`,
`url()` и `request()->url()` автоматически возвращают адрес на текущем языке. Ресурсы (`asset()`, Vite)
остаются без префикса.

```blade
{{-- в <head> --}}
@include('moonshine-translatable::alternates', ['model' => $page ?? null])

{{-- Переключатель языка --}}
@include('moonshine-translatable::switcher', ['model' => $page ?? null])
```

Если передана модель, используются ее адреса для каждого языка (`$model->url($locale)`), а языки без перевода
пропускаются. Собственные адреса на другом языке: `app(LocalizedUrls::class)->in('en', fn () => route(…))`.

В тестах используйте абсолютные адреса (`$this->get('http://localhost/en/…')`): тестовый клиент строит относительные
адреса на основе предыдущего запроса.

## Разработка

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Связанные пакеты

| Пакет | Назначение | Связь |
|---|---|---|
| [moonshine-analytics](https://github.com/SchilinskiAlexander/moonshine-analytics/blob/main/README.ru.md) | Аналитика продаж: выручка, заказы, клиенты, налоги, CSV | использует этот пакет |
| [moonshine-b2b](https://github.com/SchilinskiAlexander/moonshine-b2b/blob/main/README.ru.md) | Бизнес-клиенты с ручным утверждением для канала B2B | использует этот пакет |
| [moonshine-commissions](https://github.com/SchilinskiAlexander/moonshine-commissions/blob/main/README.ru.md) | Участие в выручке с ежемесячными расчетами | использует этот пакет |
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm/blob/main/README.ru.md) | Карточка клиента, заметки, история, сегменты и задачи | использует этот пакет |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices/blob/main/README.ru.md) | Счета и сторнирующие счета в PDF | использует этот пакет |
| [moonshine-legal-de](https://github.com/SchilinskiAlexander/moonshine-legal-de/blob/main/README.ru.md) | Юридические тексты для немецких сайтов и магазинов | использует этот пакет |
| [moonshine-lexoffice](https://github.com/SchilinskiAlexander/moonshine-lexoffice/blob/main/README.ru.md) | Передача счетов и покупателей в Lexware Office | использует этот пакет |
| [moonshine-order-files](https://github.com/SchilinskiAlexander/moonshine-order-files/blob/main/README.ru.md) | Файлы и макеты на согласование в заказах | использует этот пакет |
| [moonshine-pages](https://github.com/SchilinskiAlexander/moonshine-pages/blob/main/README.ru.md) | Страницы с подстраницами, шаблонами и меню | использует этот пакет |
| [moonshine-payments](https://github.com/SchilinskiAlexander/moonshine-payments/blob/main/README.ru.md) | Оплата через PayPal и Stripe | использует этот пакет |
| [moonshine-portfolio](https://github.com/SchilinskiAlexander/moonshine-portfolio/blob/main/README.ru.md) | Портфолио с обзором и страницами проектов | использует этот пакет |
| [moonshine-product-designer](https://github.com/SchilinskiAlexander/moonshine-product-designer/blob/main/README.ru.md) | Конструктор товаров с шаблонами и загрузкой логотипа | использует этот пакет |
| [moonshine-product-options](https://github.com/SchilinskiAlexander/moonshine-product-options/blob/main/README.ru.md) | Поля персонализации для товаров | использует этот пакет |
| [moonshine-quotes](https://github.com/SchilinskiAlexander/moonshine-quotes/blob/main/README.ru.md) | Коммерческие предложения в PDF из корзины | использует этот пакет |
| [moonshine-reviews](https://github.com/SchilinskiAlexander/moonshine-reviews/blob/main/README.ru.md) | Отзывы о товарах после выполненного заказа | использует этот пакет |
| [moonshine-seo](https://github.com/SchilinskiAlexander/moonshine-seo/blob/main/README.ru.md) | Метатеги, Schema.org, карта сайта и перенаправления | использует этот пакет |
| [moonshine-services](https://github.com/SchilinskiAlexander/moonshine-services/blob/main/README.ru.md) | Услуги с обзором и отдельными страницами | использует этот пакет |
| [moonshine-shop-channels](https://github.com/SchilinskiAlexander/moonshine-shop-channels/blob/main/README.ru.md) | Каналы продаж (например, B2C и B2B) с контролем доступа | использует этот пакет |
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.ru.md) | Магазин: каталог, корзина, оформление, заказы, личный кабинет | использует этот пакет |
| [moonshine-tier-prices](https://github.com/SchilinskiAlexander/moonshine-tier-prices/blob/main/README.ru.md) | Оптовые цены и минимальное количество | использует этот пакет |
| [moonshine-wishlist](https://github.com/SchilinskiAlexander/moonshine-wishlist/blob/main/README.ru.md) | Избранное со ссылкой для отправки | использует этот пакет |

Все пакеты предназначены для MoonShine 5: [обзор на Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Поддержать проект

Если этот пакет экономит вам время, вы можете сказать спасибо через [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). Я коплю на парусный катамаран. ⛵

## Лицензия

MIT, см. [LICENSE](LICENSE).
