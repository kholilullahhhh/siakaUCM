<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AcademicMasterSeeder extends Seeder
{
    /**
     * Menu yang termasuk dalam Phase 2.
     *
     * @var array<int, array{slug: string, name: string, icon: string, path: string, order_no: int}>
     */
    protected array $menus = [
        ['slug' => 'academic-levels.index', 'name' => 'Jenjang Akademik', 'icon' => 'ri-stack-line', 'path' => 'academic-levels', 'order_no' => 1],
        ['slug' => 'faculties.index', 'name' => 'Fakultas', 'icon' => 'ri-building-2-line', 'path' => 'faculties', 'order_no' => 2],
        ['slug' => 'study-programs.index', 'name' => 'Program Studi', 'icon' => 'ri-book-open-line', 'path' => 'study-programs', 'order_no' => 3],
        ['slug' => 'academic-years.index', 'name' => 'Tahun Akademik', 'icon' => 'ri-calendar-line', 'path' => 'academic-years', 'order_no' => 4],
        ['slug' => 'semesters.index', 'name' => 'Semester', 'icon' => 'ri-calendar-2-line', 'path' => 'semesters', 'order_no' => 5],
        ['slug' => 'academic-calendars.index', 'name' => 'Kalender Akademik', 'icon' => 'ri-calendar-event-line', 'path' => 'academic-calendars', 'order_no' => 6],
        ['slug' => 'buildings.index', 'name' => 'Gedung', 'icon' => 'ri-building-line', 'path' => 'buildings', 'order_no' => 7],
        ['slug' => 'rooms.index', 'name' => 'Ruangan', 'icon' => 'ri-door-open-line', 'path' => 'rooms', 'order_no' => 8],
        ['slug' => 'class-types.index', 'name' => 'Jenis Kelas', 'icon' => 'ri-group-line', 'path' => 'class-types', 'order_no' => 9],
    ];

    public function run(): void
    {
        $parent = Menu::updateOrCreate(
            ['slug' => 'master-data'],
            [
                'parent_id' => null,
                'name' => 'Master Akademik',
                'icon' => 'ri-database-2-line',
                'path' => null,
                'order_no' => 3,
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

        $rolePermissions = [
            'super-admin' => ['full' => $allSlugs],
            'admin' => ['full' => $allSlugs],
            'admin-akademik' => ['full' => $allSlugs],
            'pimpinan' => ['read' => $allSlugs],
            'admin-fakultas' => ['read' => [
                'academic-levels.index',
                'study-programs.index',
                'academic-years.index',
                'semesters.index',
                'academic-calendars.index',
                'buildings.index',
                'rooms.index',
            ]],
            'admin-prodi' => ['read' => [
                'academic-levels.index',
                'study-programs.index',
                'academic-years.index',
                'semesters.index',
                'academic-calendars.index',
                'buildings.index',
                'rooms.index',
                'class-types.index',
            ]],
            'dosen' => ['read' => [
                'academic-calendars.index',
                'rooms.index',
            ]],
            'mahasiswa' => ['read' => [
                'academic-calendars.index',
            ]],
            'admin-keuangan' => ['read' => [
                'semesters.index',
            ]],
        ];

        foreach ($rolePermissions as $roleSlug => $permissions) {
            $role = Role::where('slug', $roleSlug)->first();

            if (! $role) {
                continue;
            }

            $fullSlugs = $permissions['full'] ?? [];
            $readSlugs = $permissions['read'] ?? [];

            $parentPermissions = [
                'can_create' => count($fullSlugs) > 0,
                'can_read' => count($fullSlugs) > 0 || count($readSlugs) > 0,
                'can_update' => count($fullSlugs) > 0,
                'can_delete' => count($fullSlugs) > 0,
            ];

            $role->menus()->syncWithoutDetaching([
                $parent->id => $parentPermissions,
            ]);

            foreach ($fullSlugs as $slug) {
                $role->menus()->syncWithoutDetaching([
                    $menuIds[$slug] => [
                        'can_create' => true,
                        'can_read' => true,
                        'can_update' => true,
                        'can_delete' => true,
                    ],
                ]);
            }

            foreach ($readSlugs as $slug) {
                $role->menus()->syncWithoutDetaching([
                    $menuIds[$slug] => [
                        'can_create' => false,
                        'can_read' => true,
                        'can_update' => false,
                        'can_delete' => false,
                    ],
                ]);
            }
        }
    }
}
