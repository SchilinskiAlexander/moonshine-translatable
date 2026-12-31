<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineTranslatable\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;

/**
 * Sprachpräfixe in Adressen: Hauptsprache ohne Präfix, weitere Sprachen unter `/{locale}/…`.
 *
 * Das Präfix wird als Basis-URL der Anfrage gesetzt (wie bei einer Installation in einem
 * Unterordner). Dadurch passen Routen, `url()`, `route()` und `request()->url()` automatisch,
 * ohne dass Routen anderer Plugins angepasst werden müssen.
 */
final class LocalizedUrls
{
    /** Basis-URL ohne Sprachpräfix, z. B. „“ oder „/unterordner“. */
    private ?string $baseWithoutLocale = null;

    private ?string $origin = null;

    public function __construct(private readonly UrlGenerator $url) {}

    public static function enabled(): bool
    {
        return (bool) config('moonshine-translatable.url_prefixes', false);
    }

    /**
     * Setzt das Sprachpräfix als Basis-URL der laufenden Anfrage.
     */
    public function enter(Request $request, string $locale): void
    {
        $this->remember($request);

        $base = $this->baseWithoutLocale.'/'.$locale;
        $server = $request->server->all();
        // Symfony leitet die Basis-URL aus dem Skriptpfad ab, wenn die Anfrage mit dessen Ordner beginnt.
        $server['SCRIPT_NAME'] = $base.'/index.php';
        $server['PHP_SELF'] = $base.'/index.php';
        $server['SCRIPT_FILENAME'] = 'index.php';
        unset($server['ORIG_SCRIPT_NAME']);

        // „/en“ ohne Schrägstrich ist die Startseite der Sprache.
        $uri = (string) ($server['REQUEST_URI'] ?? '');
        $uriPath = (string) strtok($uri, '?');

        if ($uriPath === $base) {
            $server['REQUEST_URI'] = $base.'/'.substr($uri, \strlen($uriPath));
        }

        $request->initialize(
            $request->query->all(),
            $request->request->all(),
            $request->attributes->all(),
            $request->cookies->all(),
            $request->files->all(),
            $server,
            $request->getContent(),
        );

        // Assets (Vite, asset()) bleiben ohne Sprachpräfix.
        if (blank(config('app.asset_url'))) {
            $this->url->useAssetOrigin($this->origin.$this->baseWithoutLocale);
        }
    }

    public function remember(Request $request): void
    {
        $this->origin ??= $request->getSchemeAndHttpHost();
        $this->baseWithoutLocale ??= rtrim($request->getBaseUrl(), '/');
    }

    /**
     * Wurzel-URL einer Sprache, z. B. „https://example.com/en“.
     */
    public function root(string $locale): string
    {
        $origin = $this->origin ?? rtrim((string) config('app.url'), '/');
        $prefix = $locale === Locales::default() ? '' : '/'.$locale;

        return $origin.($this->baseWithoutLocale ?? '').$prefix;
    }

    /**
     * Führt `$callback` mit Sprache und Adress-Wurzel von `$locale` aus.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function in(string $locale, callable $callback): mixed
    {
        $previousLocale = app()->getLocale();
        app()->setLocale($locale);
        $this->url->forceRootUrl($this->root($locale));

        try {
            return $callback();
        } finally {
            app()->setLocale($previousLocale);
            // Ohne erzwungene Wurzel gilt wieder die Basis-URL der Anfrage (mit Präfix).
            $this->url->forceRootUrl(null);
        }
    }

    /**
     * Adressen der aktuellen Seite in allen Sprachen. Mit Model: dessen `url()` je Sprache,
     * nur für Sprachen, in denen das Model einen Slug bzw. Titel hat.
     *
     * @return array<string, string>
     */
    public function alternates(?Model $model = null): array
    {
        $path = request()->getPathInfo();
        $urls = [];

        foreach (Locales::active() as $locale) {
            if ($model !== null && ! $this->hasTranslation($model, $locale)) {
                continue;
            }

            $urls[$locale] = $this->in($locale, fn (): string => $model !== null && method_exists($model, 'url')
                ? (string) $model->url($locale)
                : $this->url->to($path));
        }

        return $urls;
    }

    private function hasTranslation(Model $model, string $locale): bool
    {
        if (! method_exists($model, 'getTranslation') || ! method_exists($model, 'isTranslatableAttribute')) {
            return true;
        }

        foreach (['slug', 'title', 'name'] as $attribute) {
            if ($model->isTranslatableAttribute($attribute)) {
                return trim((string) $model->getTranslation($attribute, $locale, false)) !== '';
            }
        }

        return true;
    }
}
