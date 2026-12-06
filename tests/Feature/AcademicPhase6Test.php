<?php

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\ClassOffering;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Faculty;
use App\Models\Menu;
use App\Models\Role;
use App\Models\Semester;
use App\Models\SemesterResult;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentRegistration;
use App\Models\StudyPlanCard;
use App\Models\StudyProgram;
use App\Models\TranscriptSnapshot;
use App\Models\User;
use App\Services\AcademicResultService;
use App\Services\SettingService;
use Database\Seeders\AcademicPhase5Seeder;
use Database\Seeders\AcademicPhase6Seeder;
use Database\Seeders\SiaKaRoleSeeder;
use Illuminate\Support\Facades\DB;

function phase6Admin(): User
{
    $role = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);

    return User::factory()->create(['role_id' => $role->id]);
}

function phase6Program(string $code = 'TI', int $totalSks = 6): StudyProgram
{
    $faculty = Faculty::firstOrCreate(['code' => 'FT'], ['name' => 'Fakultas Teknik', 'is_active' => true]);
    $level = AcademicLevel::firstOrCreate(['code' => 'S1'], ['name' => 'Sarjana', 'is_active' => true]);

    return StudyProgram::firstOrCreate(['code' => $code], [
        'faculty_id' => $faculty->id,
        'academic_level_id' => $level->id,
        'name' => 'Program Studi '.$code,
        'total_sks_required' => $totalSks,
        'is_active' => true,
    ]);
}

function phase6Semester(AcademicYear $year, string $code, string $startOffset): Semester
{
    $start = now()->add($startOffset);

    return Semester::firstOrCreate(['code' => $code], [
        'academic_year_id' => $year->id,
        'name' => 'Semester '.$code,
        'type' => str_contains($code, 'GENAP') ? 'genap' : 'ganjil',
        'start_date' => $start->toDateString(),
        'end_date' => $start->copy()->addMonths(5)->toDateString(),
        'registration_start' => now()->subWeek()->toDateString(),
        'registration_end' => now()->addWeek()->toDateString(),
        'krs_start' => now()->subWeek()->toDateString(),
        'krs_end' => now()->addWeek()->toDateString(),
        'is_active' => true,
    ]);
}

function phase6Course(StudyProgram $program, string $code, Curriculum $curriculum, int $sks = 3): Course
{
    $course = Course::firstOrCreate(['code' => $code], [
        'study_program_id' => $program->id,
        'name' => 'Mata Kuliah '.$code,
        'sks' => $sks,
        'type' => 'wajib',
        'is_active' => true,
    ]);

    CurriculumCourse::firstOrCreate(
        ['curriculum_id' => $curriculum->id, 'course_id' => $course->id],
        ['semester_no' => 1, 'is_required' => true, 'is_active' => true]
    );

    return $course;
}

function phase6Offering(Semester $semester, StudyProgram $program, Course $course, Curriculum $curriculum): ClassOffering
{
    return ClassOffering::create([
        'semester_id' => $semester->id,
        'course_id' => $course->id,
        'study_program_id' => $program->id,
        'curriculum_id' => $curriculum->id,
        'class_code' => 'A',
        'capacity' => 30,
        'is_active' => true,
    ]);
}

function phase6Grade(Student $student, ClassOffering $offering, Course $course, Semester $semester, float $point, float $finalScore = 80): CourseGrade
{
    return CourseGrade::create([
        'student_id' => $student->id,
        'class_offering_id' => $offering->id,
        'semester_id' => $semester->id,
        'course_id' => $course->id,
        'course_code_snapshot' => $course->code,
        'course_name_snapshot' => $course->name,
        'sks_snapshot' => $course->sks,
        'final_score' => $finalScore,
        'letter_grade' => 'B',
        'grade_point' => $point,
        'status' => 'published',
        'published_at' => now(),
    ]);
}

function phase6Student(StudyProgram $program, string $nim, ?Curriculum $curriculum = null, ?User $user = null): Student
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

beforeEach(function () {
    $this->seed(AcademicPhase5Seeder::class);
    $this->seed(AcademicPhase6Seeder::class);
    $this->admin = phase6Admin();
    $this->program = phase6Program();
    $this->year = AcademicYear::firstOrCreate(['code' => '2025/2026'], [
        'name' => 'Tahun Akademik 2025/2026',
        'start_date' => now()->subYear()->toDateString(),
        'end_date' => now()->addYear()->toDateString(),
        'is_active' => true,
    ]);
    $this->semester1 = phase6Semester($this->year, '2025/2026-GANJIL', '-6 months');
    $this->semester2 = phase6Semester($this->year, '2025/2026-GENAP', '-1 month');
    $this->curriculum = Curriculum::firstOrCreate(['code' => 'KUR-TI-2025'], [
        'study_program_id' => $this->program->id,
        'academic_year_id' => $this->year->id,
        'name' => 'Kurikulum TI 2025',
        'is_active' => true,
    ]);
});

test('phase 6 index pages render', function () {
    $this->actingAs($this->admin)->get(route('semester-results.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('transcripts.index'))->assertOk();
});

test('khs computation uses semester ips and best retake for cumulative ipk', function () {
    $student = phase6Student($this->program, '2025101', $this->curriculum);
    $courseA = phase6Course($this->program, 'TI101', $this->curriculum);
    $courseB = phase6Course($this->program, 'TI102', $this->curriculum);
    $courseC = phase6Course($this->program, 'TI103', $this->curriculum);

    $offeringA1 = phase6Offering($this->semester1, $this->program, $courseA, $this->curriculum);
    $offeringB1 = phase6Offering($this->semester1, $this->program, $courseB, $this->curriculum);
    $offeringB2 = phase6Offering($this->semester2, $this->program, $courseB, $this->curriculum);
    $offeringC2 = phase6Offering($this->semester2, $this->program, $courseC, $this->curriculum);

    phase6Grade($student, $offeringA1, $courseA, $this->semester1, 4.00, 90);
    phase6Grade($student, $offeringB1, $courseB, $this->semester1, 3.00, 75);
    phase6Grade($student, $offeringB2, $courseB, $this->semester2, 2.00, 60);
    phase6Grade($student, $offeringC2, $courseC, $this->semester2, 3.00, 75);

    $this->actingAs($this->admin)
        ->post(route('semester-results.compute'), [
            'student_id' => $student->id,
            'semester_id' => $this->semester1->id,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('semester-results.compute'), [
            'student_id' => $student->id,
            'semester_id' => $this->semester2->id,
        ])
        ->assertSessionHasNoErrors();

    $result1 = SemesterResult::where('student_id', $student->id)->where('semester_id', $this->semester1->id)->first();
    $result2 = SemesterResult::where('student_id', $student->id)->where('semester_id', $this->semester2->id)->first();

    expect((float) $result1->ips)->toBe(3.50)
        ->and((float) $result1->ipk)->toBe(3.50)
        ->and((float) $result2->ips)->toBe(2.50)
        ->and((float) $result2->ipk)->toBe(3.33);
});

test('latest retake policy changes cumulative ipk', function () {
    Setting::updateOrCreate(
        ['key' => 'academic.retake_ipk_policy'],
        ['value' => 'latest', 'group' => 'academic', 'type' => 'text', 'label' => 'Kebijakan IPK MK Ulang']
    );
    app(SettingService::class)->clearCache();

    $student = phase6Student($this->program, '2025201', $this->curriculum);
    $courseA = phase6Course($this->program, 'TI101', $this->curriculum);
    $courseB = phase6Course($this->program, 'TI102', $this->curriculum);
    $courseC = phase6Course($this->program, 'TI103', $this->curriculum);

    $offeringA1 = phase6Offering($this->semester1, $this->program, $courseA, $this->curriculum);
    $offeringB1 = phase6Offering($this->semester1, $this->program, $courseB, $this->curriculum);
    $offeringB2 = phase6Offering($this->semester2, $this->program, $courseB, $this->curriculum);
    $offeringC2 = phase6Offering($this->semester2, $this->program, $courseC, $this->curriculum);

    phase6Grade($student, $offeringA1, $courseA, $this->semester1, 4.00);
    phase6Grade($student, $offeringB1, $courseB, $this->semester1, 3.00);
    phase6Grade($student, $offeringB2, $courseB, $this->semester2, 2.00);
    phase6Grade($student, $offeringC2, $courseC, $this->semester2, 3.00);

    $result = app(AcademicResultService::class)->computeFor($student, $this->semester2);

    expect((float) $result->ips)->toBe(2.50)
        ->and((float) $result->ipk)->toBe(3.00);
});

test('published khs is visible and printable by its student only after publication', function () {
    $role = Role::firstOrCreate(['slug' => 'mahasiswa'], ['name' => 'Mahasiswa']);
    $user = User::factory()->create(['role_id' => $role->id]);

    foreach (['semester-results.index', 'transcripts.index'] as $slug) {
        $menu = Menu::where('slug', $slug)->first();
        $role->menus()->syncWithoutDetaching([
            $menu->id => ['can_create' => false, 'can_read' => true, 'can_update' => false, 'can_delete' => false],
        ]);
    }

    $student = phase6Student($this->program, '2025301', $this->curriculum, $user);
    $other = phase6Student($this->program, '2025302', $this->curriculum);
    $course = phase6Course($this->program, 'TI101', $this->curriculum);
    $otherCourse = phase6Course($this->program, 'TI102', $this->curriculum);
    $offering = phase6Offering($this->semester1, $this->program, $course, $this->curriculum);
    $otherOffering = phase6Offering($this->semester1, $this->program, $otherCourse, $this->curriculum);

    phase6Grade($student, $offering, $course, $this->semester1, 4.00);
    phase6Grade($other, $otherOffering, $otherCourse, $this->semester1, 2.00);

    app(AcademicResultService::class)->computeFor($student, $this->semester1);
    app(AcademicResultService::class)->computeFor($other, $this->semester1);
    $otherResult = SemesterResult::where('student_id', $other->id)->first();
    $otherResult->update(['is_published' => true]);

    $this->actingAs($user)
        ->get(route('semester-results.index'))
        ->assertOk()
        ->assertDontSee('2025301');

    $result = SemesterResult::where('student_id', $student->id)->first();

    $this->actingAs($this->admin)
        ->post(route('semester-results.publish', $result))
        ->assertSessionHasNoErrors();

    $response = $this->actingAs($user)->get(route('semester-results.print', $result));
    $response->assertOk()->assertHeader('content-type', 'application/pdf');

    $this->actingAs($user)
        ->get(route('transcripts.index'))
        ->assertRedirect(route('transcripts.show', $student));

    $this->actingAs($user)
        ->get(route('transcripts.show', $other))
        ->assertForbidden();
});

test('snapshot remains unchanged after dynamic grades change', function () {
    $student = phase6Student($this->program, '2025401', $this->curriculum);
    $courseA = phase6Course($this->program, 'TI101', $this->curriculum);
    $courseB = phase6Course($this->program, 'TI102', $this->curriculum);
    $offeringA = phase6Offering($this->semester1, $this->program, $courseA, $this->curriculum);
    $offeringB = phase6Offering($this->semester1, $this->program, $courseB, $this->curriculum);
    $gradeA = phase6Grade($student, $offeringA, $courseA, $this->semester1, 4.00);
    phase6Grade($student, $offeringB, $courseB, $this->semester1, 3.00);

    $this->actingAs($this->admin)
        ->post(route('transcripts.snapshots.store', $student))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $snapshot = TranscriptSnapshot::where('student_id', $student->id)->first();
    expect($snapshot->graduation_status)->toBe('eligible')
        ->and((float) $snapshot->ipk)->toBe(3.50);

    $gradeA->update(['grade_point' => 0, 'letter_grade' => 'E', 'final_score' => 10]);

    $eligibility = app(AcademicResultService::class)->eligibility($student);
    expect($eligibility['status'])->toBe('not_eligible')
        ->and($snapshot->fresh()->graduation_status)->toBe('eligible');
});

test('krs sks limit uses previous published ips', function () {
    $student = phase6Student($this->program, '2025501', $this->curriculum);

    SemesterResult::create([
        'student_id' => $student->id,
        'semester_id' => $this->semester1->id,
        'total_sks' => 6,
        'ips' => 2.50,
        'ipk' => 2.50,
        'computed_at' => now(),
        'is_published' => true,
    ]);

    StudentRegistration::create([
        'student_id' => $student->id,
        'semester_id' => $this->semester2->id,
        'status' => 'approved',
        'registered_at' => now(),
    ]);

    $card = StudyPlanCard::create([
        'student_id' => $student->id,
        'semester_id' => $this->semester2->id,
        'status' => 'draft',
    ]);

    $courseA = phase6Course($this->program, 'TI101', $this->curriculum, 10);
    $courseB = phase6Course($this->program, 'TI102', $this->curriculum, 9);
    $offeringA = phase6Offering($this->semester2, $this->program, $courseA, $this->curriculum);
    $offeringB = phase6Offering($this->semester2, $this->program, $courseB, $this->curriculum);

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.details.store', $card), ['class_offering_id' => $offeringA->id])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.details.store', $card), ['class_offering_id' => $offeringB->id])
        ->assertSessionHasErrors('total_sks');
});

test('academic phase 6 seeder is idempotent and seeds settings', function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase6Seeder::class);

    $menuCount = Menu::count();
    $roleMenuCount = DB::table('role_menu')->count();

    $this->seed(AcademicPhase6Seeder::class);

    expect(Menu::count())->toBe($menuCount)
        ->and(DB::table('role_menu')->count())->toBe($roleMenuCount);

    $this->assertDatabaseHas('settings', ['key' => 'academic.retake_ipk_policy', 'value' => 'best']);
    $this->assertDatabaseHas('settings', ['key' => 'academic.graduation_min_ipk', 'value' => '2.00']);
});

test('seeded phase 6 menus render in the sidebar', function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase6Seeder::class);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('KHS')
        ->assertSee('Transkrip');
});
