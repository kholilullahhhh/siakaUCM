<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AcademicPhase3Seeder extends Seeder
{
    /**
     * @var array<int, array{slug: string, name: string, icon: string, path: string, order_no: int}>
     */
    protected array $menus = [
        ['slug' => 'students.index', 'name' => 'Mahasiswa', 'icon' => 'ri-user-star-line', 'path' => 'students', 'order_no' => 1],
        ['slug' => 'lecturers.index', 'name' => 'Dosen', 'icon' => 'ri-user-voice-line', 'path' => 'lecturers', 'order_no' => 2],
        ['slug' => 'student-advisors.index', 'name' => 'Dosen Wali', 'icon' => 'ri-user-follow-line', 'path' => 'student-advisors', 'order_no' => 3],
        ['slug' => 'curriculums.index', 'name' => 'Kurikulum', 'icon' => 'ri-book-2-line', 'path' => 'curriculums', 'order_no' => 4],
        ['slug' => 'courses.index', 'name' => 'Mata Kuliah', 'icon' => 'ri-book-open-line', 'path' => 'courses', 'order_no' => 5],
        ['slug' => 'curriculum-courses.index', 'name' => 'Kurikulum Mata Kuliah', 'icon' => 'ri-list-check-2', 'path' => 'curriculum-courses', 'order_no' => 6],
        ['slug' => 'course-prerequisites.index', 'name' => 'Prasyarat', 'icon' => 'ri-node-tree', 'path' => 'course-prerequisites', 'order_no' => 7],
        ['slug' => 'student-histories.index', 'name' => 'Riwayat Akademik', 'icon' => 'ri-history-line', 'path' => 'student-histories', 'order_no' => 8],
    ];

    public function run(): void
    {
        $parent = Menu::updateOrCreate(
            ['slug' => 'akademik'],
            [
                'parent_id' => null,
                'name' => 'SDM & Kurikulum',
                'icon' => 'ri-graduation-cap-line',
                'path' => null,
                'order_no' => 6,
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
            'admin-fakultas' => ['read' => $allSlugs],
            'admin-prodi' => [
                'full' => [
                    'curriculums.index',
                    'courses.index',
                    'curriculum-courses.index',
                    'course-prerequisites.index',
                    'student-advisors.index',
                ],
                'read' => [
                    'students.index',
                    'lecturers.index',
                    'student-histories.index',
                ],
            ],
            'dosen' => ['read' => [
                'curriculums.index',
                'courses.index',
                'curriculum-courses.index',
                'course-prerequisites.index',
                'students.index',
                'student-advisors.index',
                'student-histories.index',
            ]],
        ];

        foreach ($rolePermissions as $roleSlug => $permissions) {
            $role = Role::where('slug', $roleSlug)->first();

            if (! $role) {
                continue;
            }

            $fullSlugs = $permissions['full'] ?? [];
            $readSlugs = $permissions['read'] ?? [];

            $role->menus()->syncWithoutDetaching([
                $parent->id => [
                    'can_create' => count($fullSlugs) > 0,
                    'can_read' => count($fullSlugs) > 0 || count($readSlugs) > 0,
                    'can_update' => count($fullSlugs) > 0,
                    'can_delete' => count($fullSlugs) > 0,
                ],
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
