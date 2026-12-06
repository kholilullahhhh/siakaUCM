<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Role;
use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Database\Seeder;

class AcademicPhase4Seeder extends Seeder
{
    /**
     * @var array<int, array{slug: string, name: string, icon: string, path: string, order_no: int}>
     */
    protected array $menus = [
        ['slug' => 'class-offerings.index', 'name' => 'Penawaran Kelas', 'icon' => 'ri-group-line', 'path' => 'class-offerings', 'order_no' => 1],
        ['slug' => 'teaching-assignments.index', 'name' => 'Dosen Pengampu', 'icon' => 'ri-user-voice-line', 'path' => 'teaching-assignments', 'order_no' => 2],
        ['slug' => 'schedules.index', 'name' => 'Jadwal', 'icon' => 'ri-calendar-schedule-line', 'path' => 'schedules', 'order_no' => 3],
        ['slug' => 'student-registrations.index', 'name' => 'Registrasi Semester', 'icon' => 'ri-file-list-3-line', 'path' => 'student-registrations', 'order_no' => 4],
        ['slug' => 'study-plan-cards.index', 'name' => 'KRS', 'icon' => 'ri-book-marked-line', 'path' => 'study-plan-cards', 'order_no' => 5],
        ['slug' => 'study-plan-cards.approval', 'name' => 'Approval KRS', 'icon' => 'ri-checkbox-circle-line', 'path' => 'study-plan-cards/approval', 'order_no' => 6],
        ['slug' => 'class-participants.index', 'name' => 'Peserta Kelas', 'icon' => 'ri-team-line', 'path' => 'class-participants', 'order_no' => 7],
    ];

    public function run(): void
    {
        $parent = Menu::updateOrCreate(
            ['slug' => 'perkuliahan'],
            [
                'parent_id' => null,
                'name' => 'Perkuliahan',
                'icon' => 'ri-book-open-line',
                'path' => null,
                'order_no' => 7,
                'is_active' => true,
            ]
        );

        $menuIds = [];

        foreach ($this->menus as $menuData) {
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

        $allSlugs = array_keys($menuIds);
        $full = ['can_create' => true, 'can_read' => true, 'can_update' => true, 'can_delete' => true];
        $read = ['can_create' => false, 'can_read' => true, 'can_update' => false, 'can_delete' => false];
        $readUpdate = ['can_create' => false, 'can_read' => true, 'can_update' => true, 'can_delete' => false];
        $createReadUpdate = ['can_create' => true, 'can_read' => true, 'can_update' => true, 'can_delete' => false];

        $grants = [];
        foreach (['super-admin', 'admin', 'admin-akademik'] as $slug) {
            $grants[$slug] = array_fill_keys($allSlugs, $full);
        }

        $grants['pimpinan'] = array_fill_keys($allSlugs, $read);

        $grants['admin-fakultas'] = [
            'class-offerings.index' => $read,
            'teaching-assignments.index' => $read,
            'schedules.index' => $read,
            'student-registrations.index' => $read,
            'study-plan-cards.index' => $read,
            'class-participants.index' => $read,
        ];

        $grants['admin-prodi'] = [
            'class-offerings.index' => $full,
            'teaching-assignments.index' => $full,
            'schedules.index' => $full,
            'student-registrations.index' => $full,
            'study-plan-cards.index' => $read,
            'study-plan-cards.approval' => $readUpdate,
            'class-participants.index' => $read,
        ];

        $grants['dosen'] = [
            'class-offerings.index' => $read,
            'teaching-assignments.index' => $read,
            'schedules.index' => $read,
            'student-registrations.index' => $read,
            'study-plan-cards.index' => $read,
            'study-plan-cards.approval' => $readUpdate,
            'class-participants.index' => $read,
        ];

        $grants['mahasiswa'] = [
            'schedules.index' => $read,
            'student-registrations.index' => $createReadUpdate,
            'study-plan-cards.index' => $createReadUpdate,
            'class-participants.index' => $read,
        ];

        foreach ($grants as $roleSlug => $menuGrants) {
            $role = Role::where('slug', $roleSlug)->first();

            if (! $role) {
                continue;
            }

            $parentPermissions = [
                'can_create' => collect($menuGrants)->contains(fn ($flags) => $flags['can_create']),
                'can_read' => collect($menuGrants)->contains(fn ($flags) => $flags['can_read']),
                'can_update' => collect($menuGrants)->contains(fn ($flags) => $flags['can_update']),
                'can_delete' => collect($menuGrants)->contains(fn ($flags) => $flags['can_delete']),
            ];

            $role->menus()->syncWithoutDetaching([$parent->id => $parentPermissions]);

            foreach ($menuGrants as $slug => $flags) {
                $role->menus()->syncWithoutDetaching([$menuIds[$slug] => $flags]);
            }
        }

        Setting::updateOrCreate(
            ['key' => 'academic.max_sks_default'],
            ['value' => '24', 'group' => 'academic', 'type' => 'number', 'label' => 'Batas Maksimal SKS per Semester']
        );

        Setting::updateOrCreate(
            ['key' => 'academic.registration_requires_payment'],
            ['value' => '0', 'group' => 'academic', 'type' => 'boolean', 'label' => 'Registrasi Memerlukan Syarat Pembayaran']
        );

        Setting::updateOrCreate(
            ['key' => 'academic.krs_requires_advisor_approval'],
            ['value' => '1', 'group' => 'academic', 'type' => 'boolean', 'label' => 'KRS Memerlukan Approval Dosen Wali']
        );

        app(SettingService::class)->clearCache();
    }
}
