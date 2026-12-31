{{--
    Sprachauswahl mit Links auf dieselbe Seite in den anderen Sprachen:
    @include('moonshine-translatable::switcher', ['model' => $page ?? null])
--}}
@php
    $switcherUrls = \SchilinskiAlexander\MoonShineTranslatable\Support\LocalizedUrls::enabled()
        ? app(\SchilinskiAlexander\MoonShineTranslatable\Support\LocalizedUrls::class)->alternates($model ?? null)
        : [];
@endphp
@if (count($switcherUrls) > 1)
    <nav class="locale-switcher" aria-label="{{ __('moonshine-translatable::messages.switcher') }}">
        <ul>
            @foreach ($switcherUrls as $switcherLocale => $switcherUrl)
                <li>
                    @if ($switcherLocale === app()->getLocale())
                        <span aria-current="true" lang="{{ $switcherLocale }}">{{ \SchilinskiAlexander\MoonShineTranslatable\Support\Locales::label($switcherLocale) }}</span>
                    @else
                        <a href="{{ $switcherUrl }}" hreflang="{{ $switcherLocale }}" lang="{{ $switcherLocale }}">{{ \SchilinskiAlexander\MoonShineTranslatable\Support\Locales::label($switcherLocale) }}</a>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
@endif
