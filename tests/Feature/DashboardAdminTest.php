<?php

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\ClassOffering;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Role;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;

function dashboardUser(string $roleSlug, ?int $facultyId = null, ?int $studyProgramId = null): User
{
    $role = Role::firstOrCreate(['slug' => $roleSlug], ['name' => ucfirst(str_replace('-', ' ', $roleSlug))]);

    return User::factory()->create([
        'role_id' => $role->id,
        'faculty_id' => $facultyId,
        'study_program_id' => $studyProgramId,
    ]);
}

function dashboardProgram(string $code, string $facultyCode, string $facultyName): StudyProgram
{
    $faculty = Faculty::firstOrCreate(['code' => $facultyCode], ['name' => $facultyName, 'is_active' => true]);
    $level = AcademicLevel::firstOrCreate(['code' => 'S1'], ['name' => 'Sarjana', 'is_active' => true]);

    return StudyProgram::firstOrCreate(['code' => $code], [
        'faculty_id' => $faculty->id,
        'academic_level_id' => $level->id,
        'name' => 'Program '.$code,
        'is_active' => true,
    ]);
}

function dashboardStudent(StudyProgram $program, string $nim, string $status = 'active', int $entryYear = 2025, ?User $user = null): Student
{
    return Student::create([
        'user_id' => $user?->id,
        'nim' => $nim,
        'name' => 'Mahasiswa '.$nim,
        'study_program_id' => $program->id,
        'entry_year' => $entryYear,
        'status' => $status,
    ]);
}

function dashboardSemester(AcademicYear $year, string $code, string $type, bool $active, string $start): Semester
{
    return Semester::create([
        'academic_year_id' => $year->id,
        'code' => $code,
        'name' => 'Semester '.$code,
        'type' => $type,
        'start_date' => $start,
        'end_date' => now()->parse($start)->addMonths(5)->toDateString(),
        'registration_start' => now()->subWeek()->toDateString(),
        'registration_end' => now()->addWeek()->toDateString(),
        'krs_start' => now()->subWeek()->toDateString(),
        'krs_end' => now()->addWeek()->toDateString(),
        'is_active' => $active,
    ]);
}

test('guest cannot access dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('empty database dashboard renders zero statistics without an active semester', function () {
    $admin = dashboardUser('admin-akademik');

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Belum ada semester aktif')
        ->assertViewHas('dashboard.stats.students_total', 0)
        ->assertViewHas('dashboard.stats.lecturers_total', 0);
});

test('administrator dashboard shows aggregate statistics from the database', function () {
    $admin = dashboardUser('admin-akademik');
    $programTi = dashboardProgram('TI', 'FT', 'Fakultas Teknik Uji');
    $programSi = dashboardProgram('SI', 'FS', 'Fakultas Sains Uji');

    for ($i = 1; $i <= 7; $i++) {
        dashboardStudent($programTi, 'TI00'.$i);
    }
    dashboardStudent($programTi, 'TI008', 'leave');
    dashboardStudent($programSi, 'SI001');
    dashboardStudent($programSi, 'SI002', 'inactive');

    Lecturer::create(['name' => 'Dosen Satu Uji', 'study_program_id' => $programTi->id, 'is_active' => true]);
    Lecturer::create(['name' => 'Dosen Dua Uji', 'study_program_id' => $programSi->id, 'is_active' => true]);
    Lecturer::create(['name' => 'Dosen Nonaktif Uji', 'study_program_id' => $programTi->id, 'is_active' => false]);
    Course::create(['study_program_id' => $programTi->id, 'code' => 'TI101', 'name' => 'Algoritma Uji', 'sks' => 3, 'type' => 'wajib', 'is_active' => true]);

    $year = AcademicYear::create([
        'code' => '2025/2026',
        'name' => 'Tahun Akademik 2025/2026',
        'start_date' => now()->subMonths(6)->toDateString(),
        'end_date' => now()->addMonths(6)->toDateString(),
        'is_active' => true,
    ]);
    $semester = dashboardSemester($year, '2025/2026-GANJIL', 'ganjil', true, now()->subMonths(2)->toDateString());
    $course = Course::where('code', 'TI101')->first();
    $offering = ClassOffering::create([
        'semester_id' => $semester->id,
        'course_id' => $course->id,
        'study_program_id' => $programTi->id,
        'class_code' => 'A',
        'capacity' => 30,
        'is_active' => true,
    ]);
    $student = Student::where('nim', 'TI001')->first();
    $session = AttendanceSession::create([
        'class_offering_id' => $offering->id,
        'meeting_no' => 1,
        'session_date' => now()->toDateString(),
        'status' => 'closed',
    ]);
    Attendance::create(['attendance_session_id' => $session->id, 'student_id' => $student->id, 'status' => 'hadir']);
    Attendance::create(['attendance_session_id' => $session->id, 'student_id' => $student->id + 1, 'status' => 'alpa']);

    ActivityLog::forceCreate([
        'user_id' => $admin->id,
        'action' => 'created',
        'description' => 'Mahasiswa baru ditambahkan (uji)',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Administrator')
        ->assertSee('Mahasiswa baru ditambahkan (uji)')
        ->assertViewHas('dashboard.stats.students_total', 10)
        ->assertViewHas('dashboard.stats.students_active', 8)
        ->assertViewHas('dashboard.stats.students_leave', 1)
        ->assertViewHas('dashboard.stats.students_inactive', 1)
        ->assertViewHas('dashboard.stats.lecturers_total', 2)
        ->assertViewHas('dashboard.stats.faculties_total', 2)
        ->assertViewHas('dashboard.stats.programs_total', 2)
        ->assertViewHas('dashboard.stats.courses_total', 1)
        ->assertViewHas('dashboard.stats.offerings_total', 1)
        ->assertViewHas('dashboard.attendance.percentage', 50.0);
});

test('dashboard filters by faculty program and semester', function () {
    $admin = dashboardUser('admin-akademik');
    $programTi = dashboardProgram('TI', 'FT', 'Fakultas Teknik Uji');
    $programSi = dashboardProgram('SI', 'FS', 'Fakultas Sains Uji');
    dashboardStudent($programTi, 'TI001');
    dashboardStudent($programTi, 'TI002');
    dashboardStudent($programSi, 'SI001');

    $year = AcademicYear::create([
        'code' => '2025/2026',
        'name' => 'Tahun Akademik 2025/2026',
        'start_date' => now()->subMonths(6)->toDateString(),
        'end_date' => now()->addMonths(6)->toDateString(),
        'is_active' => true,
    ]);
    $semester1 = dashboardSemester($year, '2025/2026-GANJIL', 'ganjil', true, now()->subMonths(2)->toDateString());
    $semester2 = dashboardSemester($year, '2025/2026-GENAP', 'genap', false, now()->toDateString());
    $course = Course::create(['study_program_id' => $programTi->id, 'code' => 'TI101', 'name' => 'Algoritma Uji', 'sks' => 3, 'type' => 'wajib', 'is_active' => true]);

    ClassOffering::create([
        'semester_id' => $semester1->id,
        'course_id' => $course->id,
        'study_program_id' => $programTi->id,
        'class_code' => 'A',
        'capacity' => 30,
        'is_active' => true,
    ]);
    ClassOffering::create([
        'semester_id' => $semester2->id,
        'course_id' => $course->id,
        'study_program_id' => $programTi->id,
        'class_code' => 'B',
        'capacity' => 30,
        'is_active' => true,
    ]);
    ClassOffering::create([
        'semester_id' => $semester2->id,
        'course_id' => $course->id,
        'study_program_id' => $programSi->id,
        'class_code' => 'A',
        'capacity' => 30,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard', ['faculty_id' => $programTi->faculty_id]))
        ->assertOk()
        ->assertViewHas('dashboard.stats.students_total', 2)
        ->assertViewHas('dashboard.stats.programs_total', 1);

    $this->actingAs($admin)
        ->get(route('dashboard', ['study_program_id' => $programSi->id]))
        ->assertOk()
        ->assertViewHas('dashboard.stats.students_total', 1)
        ->assertViewHas('dashboard.stats.courses_total', 0);

    $this->actingAs($admin)
        ->get(route('dashboard', ['semester_id' => $semester2->id]))
        ->assertOk()
        ->assertViewHas('dashboard.stats.offerings_total', 2)
        ->assertViewHas('dashboard.academic.active_offerings', 2);
});

test('admin prodi dashboard is scoped to its study program', function () {
    $programTi = dashboardProgram('TI', 'FT', 'Fakultas Teknik Uji');
    $programSi = dashboardProgram('SI', 'FS', 'Fakultas Sains Uji');
    dashboardStudent($programTi, 'TI001');
    dashboardStudent($programSi, 'SI001');

    $user = dashboardUser('admin-prodi', studyProgramId: $programTi->id);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('dashboard.stats.students_total', 1)
        ->assertViewHas('dashboard.stats.programs_total', 1)
        ->assertDontSee('Program SI');
});

test('mahasiswa still receives the user dashboard instead of the administrator dashboard', function () {
    $program = dashboardProgram('TI', 'FT', 'Fakultas Teknik Uji');
    $role = Role::firstOrCreate(['slug' => 'mahasiswa'], ['name' => 'Mahasiswa']);
    $user = User::factory()->create(['role_id' => $role->id]);
    dashboardStudent($program, 'TI001', 'active', 2025, $user);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Ringkasan SIAKA')
        ->assertDontSee('Dashboard Administrator');
});

test('admin sidebar brand shows SIAKA UCM', function () {
    $user = dashboardUser('super-admin');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('SIAKA UCM');
});
