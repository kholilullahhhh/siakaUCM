<?php

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\ClassOffering;
use App\Models\ClassParticipant;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\CoursePrerequisite;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Faculty;
use App\Models\GradeScale;
use App\Models\Lecturer;
use App\Models\Menu;
use App\Models\Role;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentRegistration;
use App\Models\StudyPlanCard;
use App\Models\StudyProgram;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\AcademicPhase5Seeder;
use Database\Seeders\SiaKaRoleSeeder;
use Illuminate\Support\Facades\DB;

function phase5Admin(): User
{
    $role = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);

    return User::factory()->create(['role_id' => $role->id]);
}

function phase5Program(string $code = 'TI', string $facultyCode = 'FT'): StudyProgram
{
    $faculty = Faculty::firstOrCreate(['code' => $facultyCode], ['name' => 'Fakultas '.$facultyCode, 'is_active' => true]);
    $level = AcademicLevel::firstOrCreate(['code' => 'S1'], ['name' => 'Sarjana', 'is_active' => true]);

    return StudyProgram::firstOrCreate(['code' => $code], [
        'faculty_id' => $faculty->id,
        'academic_level_id' => $level->id,
        'name' => 'Program Studi '.$code,
        'is_active' => true,
    ]);
}

function phase5Student(StudyProgram $program, string $nim, ?Curriculum $curriculum = null, ?User $user = null): Student
{
    return Student::create([
        'user_id' => $user?->id,
        'nim' => $nim,
        'name' => 'Mahasiswa '.$nim,
        'study_program_id' => $program->id,
        'curriculum_id' => $curriculum?->id,
        'entry_year' => 2025,
        'status' => 'active',
    ]);
}

function phase5Lecturer(StudyProgram $program, string $name, ?User $user = null): Lecturer
{
    return Lecturer::create([
        'user_id' => $user?->id,
        'name' => $name,
        'study_program_id' => $program->id,
        'is_active' => true,
    ]);
}

function phase5Course(StudyProgram $program, string $code, Curriculum $curriculum, int $sks = 3): Course
{
    $course = Course::create([
        'study_program_id' => $program->id,
        'code' => $code,
        'name' => 'Mata Kuliah '.$code,
        'sks' => $sks,
        'type' => 'wajib',
        'is_active' => true,
    ]);

    CurriculumCourse::create([
        'curriculum_id' => $curriculum->id,
        'course_id' => $course->id,
        'semester_no' => 1,
        'is_required' => true,
        'is_active' => true,
    ]);

    return $course;
}

function phase5Offering(Semester $semester, StudyProgram $program, Course $course, Curriculum $curriculum, string $classCode = 'A'): ClassOffering
{
    return ClassOffering::create([
        'semester_id' => $semester->id,
        'course_id' => $course->id,
        'study_program_id' => $program->id,
        'curriculum_id' => $curriculum->id,
        'class_code' => $classCode,
        'capacity' => 30,
        'is_active' => true,
    ]);
}

function phase5Components(ClassOffering $offering): array
{
    return [
        AssessmentComponent::create(['class_offering_id' => $offering->id, 'name' => 'Tugas', 'type' => 'tugas', 'weight' => 20, 'max_score' => 100, 'sort_order' => 1, 'is_active' => true]),
        AssessmentComponent::create(['class_offering_id' => $offering->id, 'name' => 'UTS', 'type' => 'uts', 'weight' => 30, 'max_score' => 100, 'sort_order' => 2, 'is_active' => true]),
        AssessmentComponent::create(['class_offering_id' => $offering->id, 'name' => 'UAS', 'type' => 'uas', 'weight' => 50, 'max_score' => 100, 'sort_order' => 3, 'is_active' => true]),
    ];
}

function phase5Participant(ClassOffering $offering, Student $student): ClassParticipant
{
    return ClassParticipant::create([
        'class_offering_id' => $offering->id,
        'student_id' => $student->id,
        'status' => 'active',
        'enrolled_at' => now(),
    ]);
}

function phase5RoleWithMenus(string $slug, array $permissions): Role
{
    $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst(str_replace('-', ' ', $slug))]);

    foreach ($permissions as $menuSlug => $abilities) {
        $menu = Menu::firstOrCreate(['slug' => $menuSlug], [
            'name' => 'Menu '.$menuSlug,
            'path' => '/'.str_replace('.', '/', $menuSlug),
            'order_no' => 99,
        ]);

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
    $this->seed(AcademicPhase5Seeder::class);
    $this->admin = phase5Admin();
    $this->program = phase5Program();
    $this->year = AcademicYear::firstOrCreate(['code' => '2025/2026'], [
        'name' => 'Tahun Akademik 2025/2026',
        'start_date' => now()->subMonths(5)->toDateString(),
        'end_date' => now()->addMonths(5)->toDateString(),
        'is_active' => true,
    ]);
    $this->semester = Semester::firstOrCreate(['code' => '2025/2026-GANJIL'], [
        'academic_year_id' => $this->year->id,
        'name' => 'Semester Ganjil 2025/2026',
        'type' => 'ganjil',
        'start_date' => now()->subMonths(5)->toDateString(),
        'end_date' => now()->addMonths(5)->toDateString(),
        'krs_start' => now()->subWeek()->toDateString(),
        'krs_end' => now()->addWeek()->toDateString(),
        'is_active' => true,
    ]);
    $this->curriculum = Curriculum::firstOrCreate(['code' => 'KUR-TI-2025'], [
        'study_program_id' => $this->program->id,
        'academic_year_id' => $this->year->id,
        'name' => 'Kurikulum TI 2025',
        'is_active' => true,
    ]);
});

test('phase 5 index and create pages render', function () {
    foreach (['grade-scales', 'assessment-components', 'attendance-sessions'] as $route) {
        $this->actingAs($this->admin)->get(route($route.'.index'))->assertOk();
        $this->actingAs($this->admin)->get(route($route.'.create'))->assertOk();
    }

    $this->actingAs($this->admin)->get(route('course-grades.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('course-grades.finalization'))->assertOk();
});

test('grade scale rejects overlapping active ranges', function () {
    $this->actingAs($this->admin)
        ->post(route('grade-scales.store'), [
            'letter' => 'X',
            'label' => 'Tumpang Tindih',
            'min_score' => 90,
            'max_score' => 95,
            'grade_point' => 4,
            'is_active' => 1,
        ])
        ->assertSessionHasErrors('min_score');

    $this->assertDatabaseMissing('grade_scales', ['letter' => 'X']);
});

test('assessment component rejects total weight above 100', function () {
    $course = phase4CourseForPhase5($this->program, 'TI101', $this->curriculum);
    $offering = phase5Offering($this->semester, $this->program, $course, $this->curriculum);
    phase5Components($offering);

    $this->actingAs($this->admin)
        ->post(route('assessment-components.store'), [
            'class_offering_id' => $offering->id,
            'name' => 'Tambahan',
            'type' => 'lainnya',
            'weight' => 1,
            'max_score' => 100,
            'is_active' => 1,
        ])
        ->assertSessionHasErrors('weight');
});

function phase4CourseForPhase5(StudyProgram $program, string $code, Curriculum $curriculum): Course
{
    return phase5Course($program, $code, $curriculum);
}

test('attendance workflow records participants and correction after close', function () {
    $course = phase5Course($this->program, 'TI101', $this->curriculum);
    $offering = phase5Offering($this->semester, $this->program, $course, $this->curriculum);
    $student = phase5Student($this->program, '2025101', $this->curriculum);
    phase5Participant($offering, $student);

    $session = AttendanceSession::create([
        'class_offering_id' => $offering->id,
        'meeting_no' => 1,
        'session_date' => now()->toDateString(),
        'topic' => 'Pengantar',
        'status' => 'scheduled',
    ]);

    $this->actingAs($this->admin)
        ->post(route('attendance-sessions.open', $session))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('attendance-sessions.attendances.store', $session), [
            'attendances' => [
                $student->id => ['status' => 'hadir', 'note' => ''],
            ],
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('attendances', [
        'attendance_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => 'hadir',
    ]);

    $this->actingAs($this->admin)
        ->post(route('attendance-sessions.close', $session))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('attendance-sessions.attendances.correct', $session), [
            'correction_note' => 'Mahasiswa sebenarnya izin',
            'attendances' => [
                $student->id => ['status' => 'izin', 'note' => ''],
            ],
        ])
        ->assertSessionHasNoErrors();

    $attendance = Attendance::where('attendance_session_id', $session->id)->first();
    expect($attendance->status)->toBe('izin')
        ->and($attendance->correction_note)->toBe('Mahasiswa sebenarnya izin')
        ->and($attendance->corrected_at)->not->toBeNull();
});

test('score calculation finalize publish and student visibility', function () {
    $studentRole = Role::firstOrCreate(['slug' => 'mahasiswa'], ['name' => 'Mahasiswa']);
    $studentUser = User::factory()->create(['role_id' => $studentRole->id]);
    $menu = Menu::where('slug', 'course-grades.index')->first();
    $studentRole->menus()->syncWithoutDetaching([
        $menu->id => ['can_create' => false, 'can_read' => true, 'can_update' => false, 'can_delete' => false],
    ]);

    $student = phase5Student($this->program, '2025201', $this->curriculum, $studentUser);
    $otherStudent = phase5Student($this->program, '2025202', $this->curriculum);
    $course = phase5Course($this->program, 'TI101', $this->curriculum);
    $offering = phase5Offering($this->semester, $this->program, $course, $this->curriculum);
    [$tugas, $uts, $uas] = phase5Components($offering);
    phase5Participant($offering, $student);
    phase5Participant($offering, $otherStudent);

    $this->actingAs($this->admin)
        ->post(route('course-grades.scores.store', $offering), [
            'scores' => [
                $student->id => [
                    $tugas->id => 80,
                    $uts->id => 90,
                    $uas->id => 70,
                ],
            ],
        ])
        ->assertSessionHasNoErrors();

    $grade = CourseGrade::where('student_id', $student->id)->first();
    expect((float) $grade->final_score)->toBe(78.0)
        ->and($grade->letter_grade)->toBe('B+')
        ->and((float) $grade->grade_point)->toBe(3.5)
        ->and($grade->status)->toBe('draft');

    $this->actingAs($this->admin)
        ->post(route('course-grades.finalize-offering', $offering))
        ->assertSessionHasErrors('scores');

    $this->actingAs($this->admin)
        ->post(route('course-grades.scores.store', $offering), [
            'scores' => [
                $otherStudent->id => [
                    $tugas->id => 90,
                    $uts->id => 90,
                    $uas->id => 90,
                ],
            ],
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('course-grades.finalize-offering', $offering))
        ->assertSessionHasNoErrors();

    expect($grade->fresh()->status)->toBe('finalized');

    $this->actingAs($this->admin)
        ->post(route('course-grades.scores.store', $offering), [
            'scores' => [
                $student->id => [$tugas->id => 100],
            ],
        ])
        ->assertSessionHasErrors("scores.{$student->id}");

    $this->actingAs($this->admin)
        ->post(route('course-grades.publish-offering', $offering))
        ->assertSessionHasNoErrors();

    expect($grade->fresh()->status)->toBe('published');

    $this->actingAs($studentUser)
        ->get(route('course-grades.index'))
        ->assertOk()
        ->assertSee('TI101')
        ->assertSee('B+')
        ->assertDontSee('2025202');
});

test('score input requires complete component weights', function () {
    $course = phase5Course($this->program, 'TI101', $this->curriculum);
    $offering = phase5Offering($this->semester, $this->program, $course, $this->curriculum);
    $component = AssessmentComponent::create([
        'class_offering_id' => $offering->id,
        'name' => 'Tugas',
        'type' => 'tugas',
        'weight' => 90,
        'max_score' => 100,
        'is_active' => true,
    ]);
    $student = phase5Student($this->program, '2025301', $this->curriculum);
    phase5Participant($offering, $student);

    $this->actingAs($this->admin)
        ->post(route('course-grades.scores.store', $offering), [
            'scores' => [$student->id => [$component->id => 80]],
        ])
        ->assertSessionHasErrors('weight');
});

test('only teaching lecturer can input scores for an offering', function () {
    $role = phase5RoleWithMenus('dosen', [
        'course-grades.index' => ['read' => true, 'create' => true, 'update' => true],
    ]);

    $teacherUser = User::factory()->create(['role_id' => $role->id]);
    $otherUser = User::factory()->create(['role_id' => $role->id]);
    $teacher = phase5Lecturer($this->program, 'Dosen Pengampu', $teacherUser);
    phase5Lecturer($this->program, 'Dosen Bukan Pengampu', $otherUser);

    $course = phase5Course($this->program, 'TI101', $this->curriculum);
    $offering = phase5Offering($this->semester, $this->program, $course, $this->curriculum);
    TeachingAssignment::create([
        'class_offering_id' => $offering->id,
        'lecturer_id' => $teacher->id,
        'role' => 'utama',
        'is_active' => true,
    ]);

    $this->actingAs($otherUser)
        ->get(route('course-grades.gradebook', $offering))
        ->assertForbidden();

    $this->actingAs($teacherUser)
        ->get(route('course-grades.gradebook', $offering))
        ->assertOk();
});

test('reopen published grade returns it to draft with audit reason', function () {
    $student = phase5Student($this->program, '2025401', $this->curriculum);
    $course = phase5Course($this->program, 'TI101', $this->curriculum);
    $offering = phase5Offering($this->semester, $this->program, $course, $this->curriculum);

    $grade = CourseGrade::create([
        'student_id' => $student->id,
        'class_offering_id' => $offering->id,
        'semester_id' => $this->semester->id,
        'course_id' => $course->id,
        'course_code_snapshot' => $course->code,
        'course_name_snapshot' => $course->name,
        'sks_snapshot' => $course->sks,
        'final_score' => 80,
        'letter_grade' => 'A-',
        'grade_point' => 3.75,
        'status' => 'published',
        'published_at' => now(),
        'published_by' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->post(route('course-grades.reopen', $grade), ['reason' => 'Salah input komponen'])
        ->assertSessionHasNoErrors();

    expect($grade->fresh()->status)->toBe('draft')
        ->and($grade->fresh()->published_at)->toBeNull();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'reopened',
        'subject_type' => CourseGrade::class,
        'subject_id' => $grade->id,
    ]);
});

test('krs prerequisite is enforced from published grades', function () {
    $student = phase5Student($this->program, '2025501', $this->curriculum);
    $courseA = phase5Course($this->program, 'TI101', $this->curriculum);
    $courseB = phase5Course($this->program, 'TI102', $this->curriculum);
    $offeringA = phase5Offering($this->semester, $this->program, $courseA, $this->curriculum, 'A');
    $offeringB = phase5Offering($this->semester, $this->program, $courseB, $this->curriculum, 'A');

    CoursePrerequisite::create([
        'course_id' => $courseB->id,
        'prerequisite_course_id' => $courseA->id,
        'minimum_grade' => 'C',
    ]);

    StudentRegistration::create([
        'student_id' => $student->id,
        'semester_id' => $this->semester->id,
        'status' => 'approved',
        'registered_at' => now(),
    ]);

    $card = StudyPlanCard::create([
        'student_id' => $student->id,
        'semester_id' => $this->semester->id,
        'status' => 'draft',
    ]);

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.details.store', $card), ['class_offering_id' => $offeringB->id])
        ->assertSessionHasErrors('class_offering_id');

    CourseGrade::create([
        'student_id' => $student->id,
        'class_offering_id' => $offeringA->id,
        'semester_id' => $this->semester->id,
        'course_id' => $courseA->id,
        'course_code_snapshot' => $courseA->code,
        'course_name_snapshot' => $courseA->name,
        'sks_snapshot' => $courseA->sks,
        'final_score' => 50,
        'letter_grade' => 'D',
        'grade_point' => 1,
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.details.store', $card), ['class_offering_id' => $offeringB->id])
        ->assertSessionHasErrors('class_offering_id');

    CourseGrade::where('student_id', $student->id)
        ->where('course_id', $courseA->id)
        ->update(['final_score' => 80, 'letter_grade' => 'A-', 'grade_point' => 3.75]);

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.details.store', $card), ['class_offering_id' => $offeringB->id])
        ->assertSessionHasNoErrors();
});

test('academic phase 5 seeder is idempotent and seeds default scales', function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase5Seeder::class);

    expect(GradeScale::count())->toBe(9)
        ->and(GradeScale::where('letter', 'A')->first()->grade_point == 4.00)->toBeTrue();

    $menuCount = Menu::count();
    $roleMenuCount = DB::table('role_menu')->count();
    $scaleCount = GradeScale::count();

    $this->seed(AcademicPhase5Seeder::class);

    expect(Menu::count())->toBe($menuCount)
        ->and(DB::table('role_menu')->count())->toBe($roleMenuCount)
        ->and(GradeScale::count())->toBe($scaleCount);

    $this->assertDatabaseHas('settings', ['key' => 'academic.min_attendance_percentage', 'value' => '75']);
});

test('seeded phase 5 menus render in the sidebar', function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase5Seeder::class);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Hasil Akademik')
        ->assertSee('Input Nilai')
        ->assertSee('Finalisasi Nilai');
});
