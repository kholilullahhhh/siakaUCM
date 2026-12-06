<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Role;
use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Database\Seeder;

class AcademicPhase7Seeder extends Seeder
{
    public function run(): void
    {
        $parents = [
            'keuangan' => Menu::updateOrCreate(
                ['slug' => 'keuangan'],
                [
                    'parent_id' => null,
                    'name' => 'Keuangan',
                    'icon' => 'ri-money-dollar-circle-line',
                    'path' => null,
                    'order_no' => 9,
                    'is_active' => true,
                ]
            ),
            'informasi' => Menu::updateOrCreate(
                ['slug' => 'informasi'],
                [
                    'parent_id' => null,
                    'name' => 'Informasi',
                    'icon' => 'ri-megaphone-line',
                    'path' => null,
                    'order_no' => 10,
                    'is_active' => true,
                ]
            ),
            'laporan' => Menu::updateOrCreate(
                ['slug' => 'laporan'],
                [
                    'parent_id' => null,
                    'name' => 'Laporan',
                    'icon' => 'ri-bar-chart-line',
                    'path' => null,
                    'order_no' => 11,
                    'is_active' => true,
                ]
            ),
        ];

        $menus = [
            ['slug' => 'billing-types.index', 'name' => 'Jenis Tagihan', 'icon' => 'ri-price-tag-3-line', 'path' => 'billing-types', 'order_no' => 1, 'parent' => 'keuangan'],
            ['slug' => 'student-bills.index', 'name' => 'Tagihan Mahasiswa', 'icon' => 'ri-bill-line', 'path' => 'student-bills', 'order_no' => 2, 'parent' => 'keuangan'],
            ['slug' => 'payment-records.index', 'name' => 'Pembayaran', 'icon' => 'ri-wallet-3-line', 'path' => 'payment-records', 'order_no' => 3, 'parent' => 'keuangan'],
            ['slug' => 'announcements.index', 'name' => 'Pengumuman', 'icon' => 'ri-megaphone-line', 'path' => 'announcements', 'order_no' => 1, 'parent' => 'informasi'],
            ['slug' => 'notifications.index', 'name' => 'Notifikasi', 'icon' => 'ri-notification-3-line', 'path' => 'notifications', 'order_no' => 2, 'parent' => 'informasi'],
            ['slug' => 'reports.students.index', 'name' => 'Laporan Mahasiswa', 'icon' => 'ri-user-star-line', 'path' => 'reports/students', 'order_no' => 1, 'parent' => 'laporan'],
            ['slug' => 'reports.lecturers.index', 'name' => 'Laporan Dosen', 'icon' => 'ri-user-voice-line', 'path' => 'reports/lecturers', 'order_no' => 2, 'parent' => 'laporan'],
            ['slug' => 'reports.academic.index', 'name' => 'Laporan Akademik', 'icon' => 'ri-graduation-cap-line', 'path' => 'reports/academic', 'order_no' => 3, 'parent' => 'laporan'],
            ['slug' => 'reports.finance.index', 'name' => 'Laporan Keuangan', 'icon' => 'ri-money-dollar-box-line', 'path' => 'reports/finance', 'order_no' => 4, 'parent' => 'laporan'],
        ];

        $menuIds = [];

        foreach ($menus as $menuData) {
            $menu = Menu::updateOrCreate(
                ['slug' => $menuData['slug']],
                [
                    'parent_id' => $parents[$menuData['parent']]->id,
                    'name' => $menuData['name'],
                    'icon' => $menuData['icon'],
                    'path' => $menuData['path'],
                    'order_no' => $menuData['order_no'],
                    'is_active' => true,
                ]
            );

            $menuIds[$menuData['slug']] = [
                'id' => $menu->id,
                'parent' => $menuData['parent'],
            ];
        }

        $allSlugs = array_keys($menuIds);
        $full = ['can_create' => true, 'can_read' => true, 'can_update' => true, 'can_delete' => true];
        $read = ['can_create' => false, 'can_read' => true, 'can_update' => false, 'can_delete' => false];
        $createRead = ['can_create' => true, 'can_read' => true, 'can_update' => false, 'can_delete' => false];

        $grants = [];
        foreach (['super-admin', 'admin'] as $slug) {
            $grants[$slug] = array_fill_keys($allSlugs, $full);
        }

        $grants['admin-akademik'] = [
            'billing-types.index' => $read,
            'student-bills.index' => $read,
            'payment-records.index' => $read,
            'announcements.index' => $full,
            'notifications.index' => $read,
            'reports.students.index' => $read,
            'reports.lecturers.index' => $read,
            'reports.academic.index' => $read,
            'reports.finance.index' => $read,
        ];

        $grants['pimpinan'] = array_fill_keys($allSlugs, $read);

        $grants['admin-fakultas'] = [
            'student-bills.index' => $read,
            'announcements.index' => $read,
            'notifications.index' => $read,
            'reports.students.index' => $read,
            'reports.lecturers.index' => $read,
            'reports.academic.index' => $read,
        ];

        $grants['admin-prodi'] = array_merge($grants['admin-fakultas'], []);

        $grants['dosen'] = [
            'announcements.index' => $read,
            'notifications.index' => $read,
        ];

        $grants['mahasiswa'] = [
            'student-bills.index' => $read,
            'payment-records.index' => $createRead,
            'announcements.index' => $read,
            'notifications.index' => $read,
        ];

        $grants['admin-keuangan'] = [
            'billing-types.index' => $full,
            'student-bills.index' => $full,
            'payment-records.index' => $full,
            'announcements.index' => $read,
            'notifications.index' => $read,
            'reports.finance.index' => $read,
        ];

        foreach ($grants as $roleSlug => $menuGrants) {
            $role = Role::where('slug', $roleSlug)->first();

            if (! $role) {
                continue;
            }

            foreach ($menuGrants as $slug => $flags) {
                $role->menus()->syncWithoutDetaching([$menuIds[$slug]['id'] => $flags]);
            }

            foreach ($parents as $parentSlug => $parent) {
                $parentGrants = collect($menuGrants)
                    ->filter(fn ($flags, $slug) => $menuIds[$slug]['parent'] === $parentSlug);

                if ($parentGrants->isEmpty()) {
                    continue;
                }

                $role->menus()->syncWithoutDetaching([
                    $parent->id => [
                        'can_create' => $parentGrants->contains(fn ($flags) => $flags['can_create']),
                        'can_read' => $parentGrants->contains(fn ($flags) => $flags['can_read']),
                        'can_update' => $parentGrants->contains(fn ($flags) => $flags['can_update']),
                        'can_delete' => $parentGrants->contains(fn ($flags) => $flags['can_delete']),
                    ],
                ]);
            }
        }

        Setting::updateOrCreate(
            ['key' => 'academic.registration_requires_payment'],
            ['value' => '0', 'group' => 'academic', 'type' => 'boolean', 'label' => 'Registrasi Memerlukan Syarat Pembayaran']
        );

        app(SettingService::class)->clearCache();
    }
}
