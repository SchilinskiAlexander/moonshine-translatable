<?php

declare(strict_types=1);

it('lädt die Paket-Konfiguration', function (): void {
    expect(config('moonshine-translatable'))->toBeArray();
});

it('lädt die deutschen Übersetzungen', function (): void {
    expect(__('moonshine-translatable::messages.title'))->toBe('Übersetzungen');
});
