<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Role;
use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Database\Seeder;

class AcademicPhase6Seeder extends Seeder
{
    public function run(): void
    {
        $parent = Menu::updateOrCreate(
            ['slug' => 'hasil-akademik'],
            [
                'parent_id' => null,
                'name' => 'Hasil Akademik',
                'icon' => 'ri-award-line',
                'path' => null,
                'order_no' => 8,
                'is_active' => true,
            ]
        );

        $menus = [
            ['slug' => 'semester-results.index', 'name' => 'KHS', 'icon' => 'ri-file-chart-line', 'path' => 'semester-results', 'order_no' => 5],
            ['slug' => 'transcripts.index', 'name' => 'Transkrip', 'icon' => 'ri-file-list-2-line', 'path' => 'transcripts', 'order_no' => 6],
        ];

        $menuIds = [];

        foreach ($menus as $menuData) {
            $menu = Menu::updateOrCreate(
                ['slug' => $menuData['slug']],
                [
                    'parent_id' => $parent->id,
                    'name' => $menuData['name'],
                    'icon' => $menuData['icon'],
                    'path' => $menuData['path'],
                    'order_no' => $menuData['order_no'],
                    'is_active' => true,
                ]
            );

            $menuIds[$menuData['slug']] = $menu->id;
        }

        $full = ['can_create' => true, 'can_read' => true, 'can_update' => true, 'can_delete' => true];
        $read = ['can_create' => false, 'can_read' => true, 'can_update' => false, 'can_delete' => false];
        $createReadUpdate = ['can_create' => true, 'can_read' => true, 'can_update' => true, 'can_delete' => false];

        $grants = [];
        foreach (['super-admin', 'admin', 'admin-akademik'] as $slug) {
            $grants[$slug] = array_fill_keys(array_keys($menuIds), $full);
        }

        $grants['pimpinan'] = array_fill_keys(array_keys($menuIds), $read);
        $grants['admin-fakultas'] = array_fill_keys(array_keys($menuIds), $read);
        $grants['admin-prodi'] = array_fill_keys(array_keys($menuIds), $createReadUpdate);
        $grants['dosen'] = array_fill_keys(array_keys($menuIds), $read);
        $grants['mahasiswa'] = array_fill_keys(array_keys($menuIds), $read);

        foreach ($grants as $roleSlug => $menuGrants) {
            $role = Role::where('slug', $roleSlug)->first();

            if (! $role) {
                continue;
            }

            foreach ($menuGrants as $slug => $flags) {
                $role->menus()->syncWithoutDetaching([$menuIds[$slug] => $flags]);
            }
        }

        $settings = [
            ['key' => 'academic.retake_ipk_policy', 'value' => 'best', 'type' => 'text', 'label' => 'Kebijakan IPK Mata Kuliah Ulang (best/latest)'],
            ['key' => 'academic.graduation_min_sks', 'value' => '144', 'type' => 'number', 'label' => 'Minimum SKS Kelulusan Default'],
            ['key' => 'academic.graduation_min_ipk', 'value' => '2.00', 'type' => 'number', 'label' => 'IPK Minimum Kelulusan'],
            ['key' => 'academic.graduation_pass_point', 'value' => '2.00', 'type' => 'number', 'label' => 'Grade Point Minimum Lulus'],
            ['key' => 'academic.max_sks_by_ips', 'value' => '{"0-2.99":18,"3.0-3.49":21,"3.5-4.0":24}', 'type' => 'json', 'label' => 'Batas SKS Berdasarkan IPS'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'group' => 'academic',
                    'type' => $setting['type'],
                    'label' => $setting['label'],
                ]
            );
        }

        app(SettingService::class)->clearCache();
    }
}
