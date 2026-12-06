<?php

use Illuminate\Support\Facades\Blade;

test('ui button renders link and loading states', function () {
    $link = Blade::render('<x-ui.button href="/kontak" variant="primary">Hubungi</x-ui.button>');
    $loading = Blade::render('<x-ui.button :loading="true">Memuat</x-ui.button>');

    expect($link)->toContain('href="/kontak"')
        ->and($link)->toContain('btn-pl-primary')
        ->and($link)->toContain('Hubungi')
        ->and($loading)->toContain('disabled')
        ->and($loading)->toContain('aria-busy="true"')
        ->and($loading)->toContain('pl-spinner');
});

test('ui badge and alert verification variants render', function () {
    $badge = Blade::render('<x-ui.badge variant="verification">Sedang diverifikasi</x-ui.badge>');
    $alert = Blade::render('<x-ui.alert variant="verification">Konten menunggu verifikasi.</x-ui.alert>');

    expect($badge)->toContain('pl-badge-verification')
        ->and($badge)->toContain('Sedang diverifikasi')
        ->and($alert)->toContain('pl-alert-verification')
        ->and($alert)->toContain('Konten menunggu verifikasi.');
});

test('ui stat item renders dash for null values', function () {
    $html = Blade::render('<x-ui.stat-item label="Mahasiswa" source="Sedang diverifikasi" />');

    expect($html)->toContain('&mdash;')
        ->and($html)->toContain('Mahasiswa')
        ->and($html)->toContain('pl-badge-verification');
});
