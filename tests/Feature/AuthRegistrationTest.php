<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\SettingService;

test('public registration is disabled by default', function () {
    app(SettingService::class)->clearCache();

    $this->get(route('register'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->post(route('register'), [
        'name' => 'Calon Mahasiswa',
        'email' => 'calon@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'terms' => true,
    ])->assertRedirect(route('login'));

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('Create an account');

    expect(User::where('email', 'calon@example.com')->exists())->toBeFalse();
});

test('public registration can still be enabled explicitly', function () {
    Setting::updateOrCreate(
        ['key' => 'allow_registration'],
        ['value' => '1', 'group' => 'system', 'type' => 'boolean', 'label' => 'Izinkan Registrasi Baru']
    );

    app(SettingService::class)->clearCache();

    $this->get(route('register'))->assertOk();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Create an account');
});
