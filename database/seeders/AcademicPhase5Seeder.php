<?php

namespace Database\Seeders;

use App\Models\GradeScale;
use App\Models\Menu;
use App\Models\Role;
use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Database\Seeder;

class AcademicPhase5Seeder extends Seeder
{
    /**
     * @var array<int, array{letter: string, label: string, min_score: float, max_score: float, grade_point: float}>
     */
    protected array $gradeScales = [
        ['letter' => 'A', 'label' => 'Sangat Baik', 'min_score' => 85, 'max_score' => 100, 'grade_point' => 4.00],
        ['letter' => 'A-', 'label' => 'Baik Sekali', 'min_score' => 80, 'max_score' => 84.99, 'grade_point' => 3.75],
        ['letter' => 'B+', 'label' => 'Baik', 'min_score' => 75, 'max_score' => 79.99, 'grade_point' => 3.50],
        ['letter' => 'B', 'label' => 'Cukup Baik', 'min_score' => 70, 'max_score' => 74.99, 'grade_point' => 3.00],
        ['letter' => 'B-', 'label' => 'Cukup', 'min_score' => 65, 'max_score' => 69.99, 'grade_point' => 2.75],
        ['letter' => 'C+', 'label' => 'Hampir Cukup', 'min_score' => 60, 'max_score' => 64.99, 'grade_point' => 2.50],
        ['letter' => 'C', 'label' => 'Cukup', 'min_score' => 55, 'max_score' => 59.99, 'grade_point' => 2.00],
        ['letter' => 'D', 'label' => 'Kurang', 'min_score' => 40, 'max_score' => 54.99, 'grade_point' => 1.00],
        ['letter' => 'E', 'label' => 'Gagal', 'min_score' => 0, 'max_score' => 39.99, 'grade_point' => 0.00],
    ];

    public function run(): void
    {
        foreach ($this->gradeScales as $scale) {
            GradeScale::updateOrCreate(
                ['letter' => $scale['letter']],
                $scale + ['is_active' => true]
            );
        }

        $perkuliahan = Menu::updateOrCreate(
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

        $hasilParent = Menu::updateOrCreate(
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
            ['slug' => 'attendance-sessions.index', 'name' => 'Presensi', 'icon' => 'ri-calendar-check-line', 'path' => 'attendance-sessions', 'order_no' => 8, 'parent_id' => $perkuliahan->id],
            ['slug' => 'assessment-components.index', 'name' => 'Komponen Nilai', 'icon' => 'ri-list-settings-line', 'path' => 'assessment-components', 'order_no' => 1, 'parent_id' => $hasilParent->id],
            ['slug' => 'course-grades.index', 'name' => 'Input Nilai', 'icon' => 'ri-edit-2-line', 'path' => 'course-grades', 'order_no' => 2, 'parent_id' => $hasilParent->id],
            ['slug' => 'course-grades.finalization', 'name' => 'Finalisasi Nilai', 'icon' => 'ri-lock-line', 'path' => 'course-grades/finalization', 'order_no' => 3, 'parent_id' => $hasilParent->id],
            ['slug' => 'grade-scales.index', 'name' => 'Skala Nilai', 'icon' => 'ri-scales-3-line', 'path' => 'grade-scales', 'order_no' => 4, 'parent_id' => $hasilParent->id],
        ];

        $menuIds = [];

        foreach ($menus as $menuData) {
            $menu = Menu::updateOrCreate(
                ['slug' => $menuData['slug']],
                [
                    'parent_id' => $menuData['parent_id'],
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
        $grants['admin-fakultas'] = array_fill_keys($allSlugs, $read);

        $grants['admin-prodi'] = [
            'attendance-sessions.index' => $readUpdate,
            'assessment-components.index' => $read,
            'course-grades.index' => $read,
            'course-grades.finalization' => $readUpdate,
            'grade-scales.index' => $read,
        ];

        $grants['dosen'] = [
            'attendance-sessions.index' => $full,
            'assessment-components.index' => $full,
            'course-grades.index' => $createReadUpdate,
            'course-grades.finalization' => $readUpdate,
            'grade-scales.index' => $read,
        ];

        $grants['mahasiswa'] = [
            'attendance-sessions.index' => $read,
            'course-grades.index' => $read,
        ];

        foreach ($grants as $roleSlug => $menuGrants) {
            $role = Role::where('slug', $roleSlug)->first();

            if (! $role) {
                continue;
            }

            foreach ($menuGrants as $slug => $flags) {
                $role->menus()->syncWithoutDetaching([$menuIds[$slug] => $flags]);
            }
        }

        $hasilGrants = collect($grants)->map(
            fn ($menuGrants) => collect($menuGrants)->only([
                'assessment-components.index',
                'course-grades.index',
                'course-grades.finalization',
                'grade-scales.index',
            ])
        );

        foreach ($hasilGrants as $roleSlug => $menuGrants) {
            $role = Role::where('slug', $roleSlug)->first();

            if (! $role || $menuGrants->isEmpty()) {
                continue;
            }

            $role->menus()->syncWithoutDetaching([
                $hasilParent->id => [
                    'can_create' => $menuGrants->contains(fn ($flags) => $flags['can_create']),
                    'can_read' => $menuGrants->contains(fn ($flags) => $flags['can_read']),
                    'can_update' => $menuGrants->contains(fn ($flags) => $flags['can_update']),
                    'can_delete' => $menuGrants->contains(fn ($flags) => $flags['can_delete']),
                ],
            ]);
        }

        Setting::updateOrCreate(
            ['key' => 'academic.min_attendance_percentage'],
            ['value' => '75', 'group' => 'academic', 'type' => 'number', 'label' => 'Minimum Kehadiran Referensi (%)']
        );

        Setting::updateOrCreate(
            ['key' => 'academic.grade_publish_requires_finalization'],
            ['value' => '1', 'group' => 'academic', 'type' => 'boolean', 'label' => 'Publikasi Nilai Memerlukan Finalisasi']
        );

        app(SettingService::class)->clearCache();
    }
}
