<?php

declare(strict_types=1);

return [
    /*
    | Aktive Sprachen, in denen Inhalte gepflegt werden. Ist der Wert null,
    | wird `app.active_locales` verwendet, ersatzweise `app.locale`.
    */
    'locales' => null,

    /*
    | Hauptsprache. Sie ist Pflicht und dient als Fallback. Ist der Wert null,
    | wird `app.fallback_locale` verwendet.
    */
    'default' => null,

    /*
    | Anzeigenamen der Sprachen in den Tabs.
    */
    'labels' => [
        'de' => 'Deutsch',
        'en' => 'English',
        'ru' => 'Русский',
    ],

    /*
    | Sprachpräfixe in öffentlichen Adressen: Hauptsprache ohne Präfix, weitere aktive Sprachen
    | unter `/{locale}/…` (z. B. `/en/leistungen`). Routen, `url()` und `route()` erhalten das Präfix
    | automatisch. Sprachauswahl: `moonshine-translatable::switcher`, hreflang: `moonshine-translatable::alternates`.
    */
    'url_prefixes' => false,
];
