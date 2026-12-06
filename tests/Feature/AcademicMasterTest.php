<?php

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Building;
use App\Models\Faculty;
use App\Models\Menu;
use App\Models\Role;
use App\Models\Room;
use App\Models\Semester;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\AcademicScopeService;
use Database\Seeders\AcademicMasterSeeder;
use Database\Seeders\SiaKaRoleSeeder;
use Illuminate\Support\Facades\DB;

function academicMasterAdmin(): User
{
    $role = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);

    return User::factory()->create(['role_id' => $role->id]);
}

/**
 * @param  array<string, array{read?: bool, create?: bool, update?: bool, delete?: bool}>  $permissions
 */
function academicMasterRoleWithMenus(string $slug, array $permissions): Role
{
    $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst(str_replace('-', ' ', $slug))]);

    foreach ($permissions as $menuSlug => $abilities) {
        $menu = Menu::firstOrCreate(
            ['slug' => $menuSlug],
            [
                'name' => 'Menu '.$menuSlug,
                'path' => '/'.str_replace('.', '/', $menuSlug),
                'order_no' => 99,
            ]
        );

        $role->menus()->syncWithoutDetaching([
            $menu->id => [
                'can_create' => $abilities['create'] ?? false,
                'can_read' => $abilities['read'] ?? false,
                'can_update' => $abilities['update'] ?? false,
                'can_delete' => $abilities['delete'] ?? false,
            ],
        ]);
    }

    return $role;
}

function academicMasterLevel(string $code = 'S1'): AcademicLevel
{
    return AcademicLevel::firstOrCreate(
        ['code' => $code],
        ['name' => 'Jenjang '.$code, 'is_active' => true]
    );
}

beforeEach(function () {
    $this->admin = academicMasterAdmin();
});

test('academic master index and create pages render', function () {
    $routes = [
        'academic-levels',
        'faculties',
        'study-programs',
        'academic-years',
        'semesters',
        'academic-calendars',
        'buildings',
        'rooms',
        'class-types',
    ];

    foreach ($routes as $route) {
        $this->actingAs($this->admin)->get(route($route.'.index'))->assertOk();
        $this->actingAs($this->admin)->get(route($route.'.create'))->assertOk();
    }
});

test('academic level can be created and code must be unique', function () {
    $this->actingAs($this->admin)
        ->post(route('academic-levels.store'), [
            'code' => 'S1',
            'name' => 'Sarjana',
            'is_active' => 1,
        ])
        ->assertRedirect(route('academic-levels.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('academic_levels', [
        'code' => 'S1',
        'name' => 'Sarjana',
        'is_active' => 1,
    ]);

    $this->actingAs($this->admin)
        ->post(route('academic-levels.store'), [
            'code' => 'S1',
            'name' => 'Sarjana Lain',
        ])
        ->assertSessionHasErrors('code');
});

test('faculty with study programs cannot be deleted', function () {
    $faculty = Faculty::create(['code' => 'FKIP', 'name' => 'Fakultas Keguruan']);
    $level = academicMasterLevel();

    StudyProgram::create([
        'faculty_id' => $faculty->id,
        'academic_level_id' => $level->id,
        'code' => 'PBI',
        'name' => 'Pendidikan Bahasa Indonesia',
    ]);

    $this->actingAs($this->admin)
        ->delete(route('faculties.destroy', $faculty))
        ->assertRedirect()
        ->assertSessionHasErrors('faculty');

    $this->assertDatabaseHas('faculties', ['id' => $faculty->id, 'deleted_at' => null]);
});

test('study program stores relations and rejects duplicate code', function () {
    $faculty = Faculty::create(['code' => 'FT', 'name' => 'Fakultas Teknik']);
    $level = academicMasterLevel();

    $payload = [
        'faculty_id' => $faculty->id,
        'academic_level_id' => $level->id,
        'code' => 'TI',
        'name' => 'Teknik Informatika',
        'head_name' => 'Ketua TI',
        'accreditation' => 'Baik Sekali',
        'total_sks_required' => 144,
        'is_active' => 1,
    ];

    $this->actingAs($this->admin)
        ->post(route('study-programs.store'), $payload)
        ->assertRedirect(route('study-programs.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('study_programs', [
        'code' => 'TI',
        'faculty_id' => $faculty->id,
        'academic_level_id' => $level->id,
    ]);

    $this->actingAs($this->admin)
        ->post(route('study-programs.store'), $payload)
        ->assertSessionHasErrors('code');
});

test('academic year keeps only one active record', function () {
    $this->actingAs($this->admin)->post(route('academic-years.store'), [
        'code' => '2024/2025',
        'name' => 'Tahun Akademik 2024/2025',
        'start_date' => '2024-08-01',
        'end_date' => '2025-07-31',
        'is_active' => 1,
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->admin)->post(route('academic-years.store'), [
        'code' => '2025/2026',
        'name' => 'Tahun Akademik 2025/2026',
        'start_date' => '2025-08-01',
        'end_date' => '2026-07-31',
        'is_active' => 1,
    ])->assertSessionHasNoErrors();

    expect(AcademicYear::where('code', '2024/2025')->first()->is_active)->toBeFalse()
        ->and(AcademicYear::where('code', '2025/2026')->first()->is_active)->toBeTrue();
});

test('semester validates krs dates and keeps only one active record', function () {
    $year = AcademicYear::create([
        'code' => '2025/2026',
        'name' => 'Tahun Akademik 2025/2026',
        'start_date' => '2025-08-01',
        'end_date' => '2026-07-31',
    ]);

    $this->actingAs($this->admin)->post(route('semesters.store'), [
        'academic_year_id' => $year->id,
        'code' => '2025/2026-GANJIL',
        'name' => 'Semester Ganjil 2025/2026',
        'type' => 'ganjil',
        'start_date' => '2025-08-01',
        'end_date' => '2026-01-31',
        'krs_start' => '2025-07-01',
        'krs_end' => '2025-07-15',
    ])->assertSessionHasErrors('krs_start');

    $this->assertDatabaseMissing('semesters', ['code' => '2025/2026-GANJIL']);

    $this->actingAs($this->admin)->post(route('semesters.store'), [
        'academic_year_id' => $year->id,
        'code' => '2025/2026-GANJIL',
        'name' => 'Semester Ganjil 2025/2026',
        'type' => 'ganjil',
        'start_date' => '2025-08-01',
        'end_date' => '2026-01-31',
        'krs_start' => '2025-08-10',
        'krs_end' => '2025-08-20',
        'is_active' => 1,
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->admin)->post(route('semesters.store'), [
        'academic_year_id' => $year->id,
        'code' => '2025/2026-GENAP',
        'name' => 'Semester Genap 2025/2026',
        'type' => 'genap',
        'start_date' => '2026-02-01',
        'end_date' => '2026-07-31',
        'is_active' => 1,
    ])->assertSessionHasNoErrors();

    expect(Semester::where('code', '2025/2026-GANJIL')->first()->is_active)->toBeFalse()
        ->and(Semester::where('code', '2025/2026-GENAP')->first()->is_active)->toBeTrue();
});

test('academic calendar validates date range', function () {
    $year = AcademicYear::create([
        'code' => '2025/2026',
        'name' => 'Tahun Akademik 2025/2026',
        'start_date' => '2025-08-01',
        'end_date' => '2026-07-31',
    ]);

    $semester = Semester::create([
        'academic_year_id' => $year->id,
        'code' => '2025/2026-GANJIL',
        'name' => 'Semester Ganjil',
        'type' => 'ganjil',
        'start_date' => '2025-08-01',
        'end_date' => '2026-01-31',
    ]);

    $payload = [
        'semester_id' => $semester->id,
        'title' => 'Ujian Tengah Semester',
        'event_type' => 'ujian',
        'start_date' => '2025-10-20',
        'end_date' => '2025-10-25',
        'is_active' => 1,
    ];

    $this->actingAs($this->admin)->post(route('academic-calendars.store'), array_merge($payload, [
        'end_date' => '2025-10-19',
    ]))->assertSessionHasErrors('end_date');

    $this->actingAs($this->admin)->post(route('academic-calendars.store'), $payload)
        ->assertRedirect(route('academic-calendars.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('academic_calendars', [
        'title' => 'Ujian Tengah Semester',
        'event_type' => 'ujian',
    ]);
});

test('building room and class type can be managed with deletion guards', function () {
    $this->actingAs($this->admin)->post(route('buildings.store'), [
        'code' => 'GD-A',
        'name' => 'Gedung A',
        'location' => 'Kampus Utama',
        'is_active' => 1,
    ])->assertSessionHasNoErrors();

    $building = Building::where('code', 'GD-A')->first();

    $this->actingAs($this->admin)->post(route('rooms.store'), [
        'building_id' => $building->id,
        'code' => 'R-101',
        'name' => 'Ruang 101',
        'capacity' => 40,
        'floor' => '1',
        'is_active' => 1,
    ])->assertSessionHasNoErrors();

    $room = Room::where('code', 'R-101')->first();

    $this->actingAs($this->admin)->post(route('class-types.store'), [
        'code' => 'REG',
        'name' => 'Reguler',
        'is_active' => 1,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('class_types', ['code' => 'REG']);

    $this->actingAs($this->admin)
        ->delete(route('buildings.destroy', $building))
        ->assertSessionHasErrors('building');

    $this->assertDatabaseHas('buildings', ['id' => $building->id, 'deleted_at' => null]);

    $this->actingAs($this->admin)->delete(route('rooms.destroy', $room))->assertSessionHasNoErrors();
    $this->assertSoftDeleted('rooms', ['id' => $room->id]);

    $this->actingAs($this->admin)->delete(route('buildings.destroy', $building))->assertSessionHasNoErrors();
    $this->assertSoftDeleted('buildings', ['id' => $building->id]);
});

test('academic scope service maps roles and assignments', function () {
    $faculty = Faculty::create(['code' => 'FT', 'name' => 'Fakultas Teknik']);
    $level = academicMasterLevel();
    $program = StudyProgram::create([
        'faculty_id' => $faculty->id,
        'academic_level_id' => $level->id,
        'code' => 'TI',
        'name' => 'Teknik Informatika',
    ]);

    $facultyRole = Role::create(['slug' => 'admin-fakultas', 'name' => 'Admin Fakultas']);
    $programRole = Role::create(['slug' => 'admin-prodi', 'name' => 'Admin Prodi']);
    $academicRole = Role::create(['slug' => 'admin-akademik', 'name' => 'Admin Akademik']);

    $facultyUser = User::factory()->create([
        'role_id' => $facultyRole->id,
        'faculty_id' => $faculty->id,
    ]);

    $programUser = User::factory()->create([
        'role_id' => $programRole->id,
        'study_program_id' => $program->id,
    ]);

    $academicUser = User::factory()->create(['role_id' => $academicRole->id]);

    $service = app(AcademicScopeService::class);

    expect($service->for($facultyUser)->facultyId)->toBe($faculty->id)
        ->and($service->for($facultyUser)->all)->toBeFalse()
        ->and($service->for($programUser)->studyProgramId)->toBe($program->id)
        ->and($service->for($academicUser)->all)->toBeTrue();
});

test('faculty list respects academic scope', function () {
    $facultyA = Faculty::create(['code' => 'FA', 'name' => 'Fakultas A']);
    $facultyB = Faculty::create(['code' => 'FB', 'name' => 'Fakultas B']);
    $level = academicMasterLevel();

    $programA = StudyProgram::create([
        'faculty_id' => $facultyA->id,
        'academic_level_id' => $level->id,
        'code' => 'PA',
        'name' => 'Program Studi A',
    ]);

    StudyProgram::create([
        'faculty_id' => $facultyB->id,
        'academic_level_id' => $level->id,
        'code' => 'PB',
        'name' => 'Program Studi B',
    ]);

    $role = academicMasterRoleWithMenus('admin-fakultas', [
        'faculties.index' => ['read' => true],
        'study-programs.index' => ['read' => true],
    ]);

    $user = User::factory()->create([
        'role_id' => $role->id,
        'faculty_id' => $facultyA->id,
    ]);

    $this->actingAs($user)->get(route('faculties.index'))
        ->assertOk()
        ->assertSee($facultyA->name)
        ->assertDontSee($facultyB->name);

    $this->actingAs($user)->get(route('study-programs.index'))
        ->assertOk()
        ->assertSee($programA->name)
        ->assertDontSee('Program Studi B');
});

test('academic master actions require the mapped permission', function () {
    $role = academicMasterRoleWithMenus('academic-level-reader', [
        'academic-levels.index' => ['read' => true],
    ]);

    $user = User::factory()->create(['role_id' => $role->id]);

    $this->actingAs($user)->get(route('academic-levels.index'))->assertOk();

    $this->actingAs($user)->post(route('academic-levels.store'), [
        'code' => 'S2',
        'name' => 'Magister',
    ])->assertForbidden();
});

test('academic master seeder is idempotent and grants permissions', function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicMasterSeeder::class);

    expect(Role::whereIn('slug', [
        'admin-akademik',
        'pimpinan',
        'admin-fakultas',
        'admin-prodi',
        'dosen',
        'mahasiswa',
        'admin-keuangan',
    ])->count())->toBe(7);

    expect(Menu::whereIn('slug', [
        'master-data',
        'academic-levels.index',
        'faculties.index',
        'study-programs.index',
        'academic-years.index',
        'semesters.index',
        'academic-calendars.index',
        'buildings.index',
        'rooms.index',
        'class-types.index',
    ])->count())->toBe(10);

    $menuCount = Menu::count();
    $roleMenuCount = DB::table('role_menu')->count();

    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicMasterSeeder::class);

    expect(Menu::count())->toBe($menuCount)
        ->and(DB::table('role_menu')->count())->toBe($roleMenuCount);

    $adminAkademik = Role::where('slug', 'admin-akademik')->first();
    $adminFakultas = Role::where('slug', 'admin-fakultas')->first();

    $facultyMenu = $adminAkademik->menus()->where('menus.slug', 'faculties.index')->first();
    $scopedMenu = $adminFakultas->menus()->where('menus.slug', 'faculties.index')->first();

    expect($facultyMenu)->not->toBeNull()
        ->and((bool) $facultyMenu->pivot->can_create)->toBeTrue()
        ->and($scopedMenu)->toBeNull();
});

test('seeded academic master menus render in the sidebar', function () {
    $this->seed(AcademicMasterSeeder::class);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Master Akademik')
        ->assertSee('Jenjang Akademik')
        ->assertSee('Kalender Akademik');
});

test('user academic scope assignment validates faculty and program consistency', function () {
    $facultyA = Faculty::create(['code' => 'FA', 'name' => 'Fakultas A']);
    $facultyB = Faculty::create(['code' => 'FB', 'name' => 'Fakultas B']);
    $level = academicMasterLevel();

    $programA = StudyProgram::create([
        'faculty_id' => $facultyA->id,
        'academic_level_id' => $level->id,
        'code' => 'PA',
        'name' => 'Program Studi A',
    ]);

    $programB = StudyProgram::create([
        'faculty_id' => $facultyB->id,
        'academic_level_id' => $level->id,
        'code' => 'PB',
        'name' => 'Program Studi B',
    ]);

    $role = Role::firstOrCreate(['slug' => 'admin-prodi'], ['name' => 'Admin Program Studi']);

    $this->actingAs($this->admin)->post(route('user.store'), [
        'name' => 'Admin Prodi A',
        'email' => 'prodi.a@example.com',
        'password' => 'secret123',
        'role_id' => $role->id,
        'faculty_id' => $facultyA->id,
        'study_program_id' => $programA->id,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', [
        'email' => 'prodi.a@example.com',
        'faculty_id' => $facultyA->id,
        'study_program_id' => $programA->id,
    ]);

    $this->actingAs($this->admin)->post(route('user.store'), [
        'name' => 'Admin Prodi Salah',
        'email' => 'prodi.salah@example.com',
        'password' => 'secret123',
        'role_id' => $role->id,
        'faculty_id' => $facultyA->id,
        'study_program_id' => $programB->id,
    ])->assertSessionHasErrors('study_program_id');

    $this->assertDatabaseMissing('users', ['email' => 'prodi.salah@example.com']);
});

test('parent deletion is still blocked by a soft deleted study program', function () {
    $faculty = Faculty::create(['code' => 'FT', 'name' => 'Fakultas Teknik']);
    $level = academicMasterLevel();

    $program = StudyProgram::create([
        'faculty_id' => $faculty->id,
        'academic_level_id' => $level->id,
        'code' => 'TI',
        'name' => 'Teknik Informatika',
    ]);

    $program->delete();

    $this->actingAs($this->admin)
        ->delete(route('faculties.destroy', $faculty))
        ->assertSessionHasErrors('faculty');

    $this->actingAs($this->admin)
        ->delete(route('academic-levels.destroy', $level))
        ->assertSessionHasErrors('academic_level');

    $this->assertDatabaseHas('faculties', ['id' => $faculty->id, 'deleted_at' => null]);
    $this->assertDatabaseHas('academic_levels', ['id' => $level->id]);
});
