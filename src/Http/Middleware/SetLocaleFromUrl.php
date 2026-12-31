<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineTranslatable\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use SchilinskiAlexander\MoonShineTranslatable\Support\Locales;
use SchilinskiAlexander\MoonShineTranslatable\Support\LocalizedUrls;
use Symfony\Component\HttpFoundation\Response;

/**
 * Liest die Sprache aus dem ersten Pfadsegment (`/en/…`, `/ru/…`) und setzt es als Basis-URL.
 * Die Hauptsprache hat kein Präfix; `/de/…` leitet dauerhaft auf die Adresse ohne Präfix um.
 * Nur aktiv mit `moonshine-translatable.url_prefixes` = true.
 */
final class SetLocaleFromUrl
{
    public function __construct(private readonly LocalizedUrls $urls) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! LocalizedUrls::enabled()) {
            return $next($request);
        }

        $this->urls->remember($request);

        $segment = (string) $request->segment(1);
        $default = Locales::default();

        if ($segment === $default && $request->isMethodSafe()) {
            $rest = substr($request->getPathInfo(), \strlen('/'.$segment));
            $query = $request->getQueryString();

            return redirect()->to($this->urls->root($default).($rest === '' ? '/' : $rest).($query !== null ? '?'.$query : ''), 301);
        }

        if ($segment !== $default && \in_array($segment, Locales::active(), true)) {
            $this->urls->enter($request, $segment);
            app()->setLocale($segment);
        } else {
            app()->setLocale($default);
        }

        return $next($request);
    }
}
