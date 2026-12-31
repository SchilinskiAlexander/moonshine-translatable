{{--
    hreflang-Verweise auf dieselbe Seite in den anderen Sprachen, im <head>:
    @include('moonshine-translatable::alternates', ['model' => $page ?? null])
--}}
@php
    $alternateUrls = \SchilinskiAlexander\MoonShineTranslatable\Support\LocalizedUrls::enabled()
        ? app(\SchilinskiAlexander\MoonShineTranslatable\Support\LocalizedUrls::class)->alternates($model ?? null)
        : [];
    $defaultLocale = \SchilinskiAlexander\MoonShineTranslatable\Support\Locales::default();
@endphp
@if (count($alternateUrls) > 1)
    @foreach ($alternateUrls as $alternateLocale => $alternateUrl)
        <link rel="alternate" hreflang="{{ $alternateLocale }}" href="{{ $alternateUrl }}">
    @endforeach
    @isset($alternateUrls[$defaultLocale])
        <link rel="alternate" hreflang="x-default" href="{{ $alternateUrls[$defaultLocale] }}">
    @endisset
@endif
