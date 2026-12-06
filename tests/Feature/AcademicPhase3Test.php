<?php

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\CoursePrerequisite;
use App\Models\Curriculum;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Menu;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentAcademicAdvisor;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\AcademicPhase3Seeder;
use Database\Seeders\SiaKaRoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

function phase3Admin(): User
{
    $role = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);

    return User::factory()->create(['role_id' => $role->id]);
}

function phase3Program(string $code = 'TI', string $facultyCode = 'FT'): StudyProgram
{
    $faculty = Faculty::firstOrCreate(
        ['code' => $facultyCode],
        ['name' => 'Fakultas '.$facultyCode, 'is_active' => true]
    );

    $level = AcademicLevel::firstOrCreate(
        ['code' => 'S1'],
        ['name' => 'Sarjana', 'is_active' => true]
    );

    return StudyProgram::firstOrCreate(
        ['code' => $code],
        [
            'faculty_id' => $faculty->id,
            'academic_level_id' => $level->id,
            'name' => 'Program Studi '.$code,
            'is_active' => true,
        ]
    );
}

function phase3Year(string $code = '2025/2026'): AcademicYear
{
    return AcademicYear::firstOrCreate(
        ['code' => $code],
        [
            'name' => 'Tahun Akademik '.$code,
            'start_date' => '2025-08-01',
            'end_date' => '2026-07-31',
            'is_active' => true,
        ]
    );
}

function phase3RoleWithMenus(string $slug, array $permissions): Role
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

beforeEach(function () {
    $this->admin = phase3Admin();
    $this->program = phase3Program();
    $this->otherProgram = phase3Program('SI', 'FT2');
    $this->year = phase3Year();
});

test('phase 3 index and create pages render', function () {
    $routes = [
        'students',
        'lecturers',
        'student-advisors',
        'curriculums',
        'courses',
        'curriculum-courses',
        'course-prerequisites',
        'student-histories',
    ];

    foreach ($routes as $route) {
        $this->actingAs($this->admin)->get(route($route.'.index'))->assertOk();
        $this->actingAs($this->admin)->get(route($route.'.create'))->assertOk();
    }
});

test('student can be created with unique nim and initial history', function () {
    $payload = [
        'nim' => '2025001',
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'study_program_id' => $this->program->id,
        'entry_year' => 2025,
        'status' => 'active',
    ];

    $this->actingAs($this->admin)
        ->post(route('students.store'), $payload)
        ->assertRedirect(route('students.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('students', [
        'nim' => '2025001',
        'study_program_id' => $this->program->id,
    ]);

    $student = Student::where('nim', '2025001')->first();

    expect($student->academicHistories()->count())->toBe(1);

    $payload['name'] = 'Budi Lain';

    $this->actingAs($this->admin)
        ->post(route('students.store'), $payload)
        ->assertSessionHasErrors('nim');
});

test('student curriculum must belong to the selected study program', function () {
    $curriculum = Curriculum::create([
        'study_program_id' => $this->otherProgram->id,
        'academic_year_id' => $this->year->id,
        'code' => 'KUR-SI-2025',
        'name' => 'Kurikulum SI 2025',
    ]);

    $this->actingAs($this->admin)
        ->post(route('students.store'), [
            'nim' => '2025002',
            'name' => 'Siti Salah Kurikulum',
            'study_program_id' => $this->program->id,
            'curriculum_id' => $curriculum->id,
            'entry_year' => 2025,
            'status' => 'active',
        ])
        ->assertSessionHasErrors('curriculum_id');

    $this->assertDatabaseMissing('students', ['nim' => '2025002']);
});

test('lecturer nidn and nip are unique only when filled', function () {
    $payload = [
        'nidn' => '1234567890',
        'nip' => '198001012005011001',
        'name' => 'Dr. Andi',
        'study_program_id' => $this->program->id,
        'is_active' => 1,
    ];

    $this->actingAs($this->admin)
        ->post(route('lecturers.store'), $payload)
        ->assertSessionHasNoErrors();

    $payload['name'] = 'Dr. Andi Lain';

    $this->actingAs($this->admin)
        ->post(route('lecturers.store'), $payload)
        ->assertSessionHasErrors(['nidn', 'nip']);

    $this->actingAs($this->admin)
        ->post(route('lecturers.store'), [
            'name' => 'Dosen Tanpa NIDN',
            'study_program_id' => $this->program->id,
            'is_active' => 1,
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('lecturers', ['name' => 'Dosen Tanpa NIDN', 'nidn' => null, 'nip' => null]);
});

test('curriculum keeps only one active record per study program', function () {
    $make = fn (string $code) => [
        'study_program_id' => $this->program->id,
        'academic_year_id' => $this->year->id,
        'code' => $code,
        'name' => 'Kurikulum '.$code,
        'is_active' => 1,
    ];

    $this->actingAs($this->admin)->post(route('curriculums.store'), $make('KUR-2023'))->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post(route('curriculums.store'), $make('KUR-2025'))->assertSessionHasNoErrors();

    expect(Curriculum::where('code', 'KUR-2023')->first()->is_active)->toBeFalse()
        ->and(Curriculum::where('code', 'KUR-2025')->first()->is_active)->toBeTrue();
});

test('course code is globally unique and sks must be positive', function () {
    $payload = [
        'study_program_id' => $this->program->id,
        'code' => 'TI101',
        'name' => 'Algoritma',
        'sks' => 3,
        'type' => 'wajib',
        'is_active' => 1,
    ];

    $this->actingAs($this->admin)->post(route('courses.store'), $payload)->assertSessionHasNoErrors();

    $payload['study_program_id'] = $this->otherProgram->id;
    $payload['name'] = 'Kode Sama Prodi Lain';

    $this->actingAs($this->admin)->post(route('courses.store'), $payload)->assertSessionHasErrors('code');

    $payload['code'] = 'TI102';
    $payload['sks'] = 0;

    $this->actingAs($this->admin)->post(route('courses.store'), $payload)->assertSessionHasErrors('sks');
});

test('curriculum course rejects a course from another study program', function () {
    $curriculum = Curriculum::create([
        'study_program_id' => $this->program->id,
        'academic_year_id' => $this->year->id,
        'code' => 'KUR-TI-2025',
        'name' => 'Kurikulum TI 2025',
        'is_active' => true,
    ]);

    $foreignCourse = Course::create([
        'study_program_id' => $this->otherProgram->id,
        'code' => 'SI101',
        'name' => 'Sistem Informasi',
        'sks' => 3,
        'type' => 'wajib',
    ]);

    $this->actingAs($this->admin)
        ->post(route('curriculum-courses.store'), [
            'curriculum_id' => $curriculum->id,
            'course_id' => $foreignCourse->id,
            'semester_no' => 1,
            'is_required' => 1,
            'is_active' => 1,
        ])
        ->assertSessionHasErrors('course_id');

    $this->assertDatabaseMissing('curriculum_courses', [
        'curriculum_id' => $curriculum->id,
        'course_id' => $foreignCourse->id,
    ]);
});

test('course prerequisite rejects self reference and cycles', function () {
    $courseA = Course::create([
        'study_program_id' => $this->program->id,
        'code' => 'MK-A',
        'name' => 'Mata Kuliah A',
        'sks' => 3,
        'type' => 'wajib',
    ]);

    $courseB = Course::create([
        'study_program_id' => $this->program->id,
        'code' => 'MK-B',
        'name' => 'Mata Kuliah B',
        'sks' => 3,
        'type' => 'wajib',
    ]);

    $courseC = Course::create([
        'study_program_id' => $this->program->id,
        'code' => 'MK-C',
        'name' => 'Mata Kuliah C',
        'sks' => 3,
        'type' => 'wajib',
    ]);

    CoursePrerequisite::create([
        'course_id' => $courseB->id,
        'prerequisite_course_id' => $courseA->id,
    ]);

    CoursePrerequisite::create([
        'course_id' => $courseC->id,
        'prerequisite_course_id' => $courseB->id,
    ]);

    $this->actingAs($this->admin)
        ->post(route('course-prerequisites.store'), [
            'course_id' => $courseA->id,
            'prerequisite_course_id' => $courseA->id,
        ])
        ->assertSessionHasErrors('prerequisite_course_id');

    $this->actingAs($this->admin)
        ->post(route('course-prerequisites.store'), [
            'course_id' => $courseA->id,
            'prerequisite_course_id' => $courseC->id,
        ])
        ->assertSessionHasErrors('prerequisite_course_id');

    $this->assertDatabaseMissing('course_prerequisites', [
        'course_id' => $courseA->id,
        'prerequisite_course_id' => $courseC->id,
    ]);
});

test('student advisor assignment is unique per academic year', function () {
    $student = Student::create([
        'nim' => '2025100',
        'name' => 'Mahasiswa Wali',
        'study_program_id' => $this->program->id,
        'entry_year' => 2025,
        'status' => 'active',
    ]);

    $lecturerA = Lecturer::create([
        'name' => 'Dosen Wali A',
        'study_program_id' => $this->program->id,
    ]);

    $lecturerB = Lecturer::create([
        'name' => 'Dosen Wali B',
        'study_program_id' => $this->program->id,
    ]);

    $payload = [
        'student_id' => $student->id,
        'lecturer_id' => $lecturerA->id,
        'academic_year_id' => $this->year->id,
        'is_active' => 1,
    ];

    $this->actingAs($this->admin)
        ->post(route('student-advisors.store'), $payload)
        ->assertSessionHasNoErrors();

    $payload['lecturer_id'] = $lecturerB->id;

    $this->actingAs($this->admin)
        ->post(route('student-advisors.store'), $payload)
        ->assertSessionHasErrors('student_id');

    expect(StudentAcademicAdvisor::count())->toBe(1);
});

test('student and lecturer lists respect study program scope', function () {
    Student::create([
        'nim' => '2025201',
        'name' => 'Mahasiswa Prodi A',
        'study_program_id' => $this->program->id,
        'entry_year' => 2025,
        'status' => 'active',
    ]);

    Student::create([
        'nim' => '2025202',
        'name' => 'Mahasiswa Prodi B',
        'study_program_id' => $this->otherProgram->id,
        'entry_year' => 2025,
        'status' => 'active',
    ]);

    Lecturer::create([
        'name' => 'Dosen Prodi A',
        'study_program_id' => $this->program->id,
    ]);

    Lecturer::create([
        'name' => 'Dosen Prodi B',
        'study_program_id' => $this->otherProgram->id,
    ]);

    $role = phase3RoleWithMenus('admin-prodi', [
        'students.index' => ['read' => true],
        'lecturers.index' => ['read' => true],
    ]);

    $user = User::factory()->create([
        'role_id' => $role->id,
        'study_program_id' => $this->program->id,
    ]);

    $this->actingAs($user)->get(route('students.index'))
        ->assertOk()
        ->assertSee('Mahasiswa Prodi A')
        ->assertDontSee('Mahasiswa Prodi B');

    $this->actingAs($user)->get(route('lecturers.index'))
        ->assertOk()
        ->assertSee('Dosen Prodi A')
        ->assertDontSee('Dosen Prodi B');
});

test('student import skips invalid rows and reports errors', function () {
    $csv = implode("\n", [
        'nim,nama,email,telepon,tempat_lahir,tanggal_lahir,jenis_kelamin,alamat,kode_prodi,kode_kurikulum,tahun_masuk,jalur_masuk,tanggal_masuk,status',
        '2025301,Budi Impor,budi.impor@example.com,0812,,,,,TI,,2025,SNBP,2025-08-01,active',
        '2025301,Budi Duplikat,duplikat@example.com,0813,,,,,TI,,2025,SNBP,2025-08-01,active',
        '2025302,Siti Kode Salah,siti@example.com,0814,,,,,XX,,2025,SNBP,2025-08-01,active',
    ]);

    $this->actingAs($this->admin)
        ->post(route('students.import.excel'), [
            'file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
        ])
        ->assertRedirect()
        ->assertSessionHas('success')
        ->assertSessionHas('import_errors');

    $this->assertDatabaseHas('students', ['nim' => '2025301']);
    $this->assertDatabaseMissing('students', ['nim' => '2025302']);
    $this->assertDatabaseMissing('students', ['email' => 'duplikat@example.com']);
});

test('student export respects the active filter', function () {
    Student::create([
        'nim' => '2025401',
        'name' => 'Mahasiswa Export A',
        'study_program_id' => $this->program->id,
        'entry_year' => 2025,
        'status' => 'active',
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('students.export.excel', ['study_program_id' => $this->program->id]));

    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('daftar-mahasiswa');
});

test('phase 3 actions require the mapped permission', function () {
    $role = phase3RoleWithMenus('student-reader', [
        'students.index' => ['read' => true],
    ]);

    $user = User::factory()->create(['role_id' => $role->id]);

    $this->actingAs($user)->get(route('students.index'))->assertOk();

    $this->actingAs($user)->post(route('students.store'), [
        'nim' => '2025501',
        'name' => 'Tidak Boleh',
        'study_program_id' => $this->program->id,
        'entry_year' => 2025,
        'status' => 'active',
    ])->assertForbidden();
});

test('academic phase 3 seeder is idempotent and grants permissions', function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase3Seeder::class);

    expect(Menu::where('slug', 'akademik')->exists())->toBeTrue()
        ->and(Menu::whereIn('slug', [
            'students.index',
            'lecturers.index',
            'student-advisors.index',
            'curriculums.index',
            'courses.index',
            'curriculum-courses.index',
            'course-prerequisites.index',
            'student-histories.index',
        ])->count())->toBe(8);

    $menuCount = Menu::count();
    $roleMenuCount = DB::table('role_menu')->count();

    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase3Seeder::class);

    expect(Menu::count())->toBe($menuCount)
        ->and(DB::table('role_menu')->count())->toBe($roleMenuCount);

    $adminProdi = Role::where('slug', 'admin-prodi')->first();
    $studentMenu = $adminProdi->menus()->where('menus.slug', 'students.index')->first();
    $courseMenu = $adminProdi->menus()->where('menus.slug', 'courses.index')->first();

    expect($studentMenu)->not->toBeNull()
        ->and((bool) $studentMenu->pivot->can_read)->toBeTrue()
        ->and((bool) $studentMenu->pivot->can_create)->toBeFalse()
        ->and($courseMenu)->not->toBeNull()
        ->and((bool) $courseMenu->pivot->can_create)->toBeTrue();
});

test('seeded phase 3 menus render in the sidebar', function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase3Seeder::class);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('SDM & Kurikulum')
        ->assertSee('Mahasiswa')
        ->assertSee('Kurikulum');
});
