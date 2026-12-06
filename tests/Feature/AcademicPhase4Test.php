<?php

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\ClassOffering;
use App\Models\ClassParticipant;
use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Menu;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentAcademicAdvisor;
use App\Models\StudentRegistration;
use App\Models\StudyPlanCard;
use App\Models\StudyPlanDetail;
use App\Models\StudyProgram;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\AcademicPhase4Seeder;
use Database\Seeders\SiaKaRoleSeeder;
use Illuminate\Support\Facades\DB;

function phase4Admin(): User
{
    $role = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);

    return User::factory()->create(['role_id' => $role->id]);
}

function phase4Program(string $code = 'TI', string $facultyCode = 'FT'): StudyProgram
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

function phase4RoleWithMenus(string $slug, array $permissions): Role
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

function phase4Student(StudyProgram $program, string $nim, string $status = 'active', ?Curriculum $curriculum = null, ?User $user = null): Student
{
    return Student::create([
        'user_id' => $user?->id,
        'nim' => $nim,
        'name' => 'Mahasiswa '.$nim,
        'study_program_id' => $program->id,
        'curriculum_id' => $curriculum?->id,
        'entry_year' => 2025,
        'status' => $status,
    ]);
}

function phase4Lecturer(StudyProgram $program, string $name, ?User $user = null): Lecturer
{
    return Lecturer::create([
        'user_id' => $user?->id,
        'name' => $name,
        'study_program_id' => $program->id,
        'is_active' => true,
    ]);
}

function phase4Course(?StudyProgram $program, string $code, Curriculum $curriculum, int $sks = 3): Course
{
    $course = Course::create([
        'study_program_id' => $program?->id,
        'code' => $code,
        'name' => 'Mata Kuliah '.$code,
        'sks' => $sks,
        'semester_recommended' => 1,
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

function phase4Offering(Semester $semester, StudyProgram $program, Course $course, string $classCode = 'A', int $capacity = 30, ?Curriculum $curriculum = null, ?Room $room = null): ClassOffering
{
    return ClassOffering::create([
        'semester_id' => $semester->id,
        'course_id' => $course->id,
        'study_program_id' => $program->id,
        'curriculum_id' => $curriculum?->id,
        'class_code' => $classCode,
        'capacity' => $capacity,
        'room_id' => $room?->id,
        'is_active' => true,
    ]);
}

function phase4Registration(Student $student, Semester $semester, string $status = 'approved'): StudentRegistration
{
    return StudentRegistration::create([
        'student_id' => $student->id,
        'semester_id' => $semester->id,
        'status' => $status,
        'registered_at' => $status === 'draft' ? null : now(),
    ]);
}

function phase4SubmittedCard(Student $student, Semester $semester, ClassOffering $offering, Lecturer $advisor): StudyPlanCard
{
    $card = StudyPlanCard::create([
        'student_id' => $student->id,
        'semester_id' => $semester->id,
        'academic_advisor_id' => $advisor->id,
        'status' => 'submitted',
        'total_sks' => $offering->course->sks,
        'submitted_at' => now(),
    ]);

    StudyPlanDetail::create([
        'study_plan_card_id' => $card->id,
        'class_offering_id' => $offering->id,
        'sks_snapshot' => $offering->course->sks,
        'status' => 'active',
    ]);

    return $card;
}

beforeEach(function () {
    $this->admin = phase4Admin();
    $this->program = phase4Program();
    $this->otherProgram = phase4Program('SI', 'FT2');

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
        'registration_start' => now()->subWeek()->toDateString(),
        'registration_end' => now()->addWeek()->toDateString(),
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

    $this->room = Room::firstOrCreate(['code' => 'R-101'], [
        'name' => 'Ruang 101',
        'capacity' => 2,
        'is_active' => true,
    ]);
});

test('phase 4 index and create pages render', function () {
    $routes = [
        'class-offerings',
        'teaching-assignments',
        'schedules',
        'student-registrations',
        'study-plan-cards',
    ];

    foreach ($routes as $route) {
        $this->actingAs($this->admin)->get(route($route.'.index'))->assertOk();
        $this->actingAs($this->admin)->get(route($route.'.create'))->assertOk();
    }

    $this->actingAs($this->admin)->get(route('class-participants.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('study-plan-cards.approval'))->assertOk();
});

test('class offering validates curriculum capacity and room capacity', function () {
    $course = phase4Course($this->program, 'TI101', $this->curriculum);
    $otherCurriculum = Curriculum::create([
        'study_program_id' => $this->otherProgram->id,
        'academic_year_id' => $this->year->id,
        'code' => 'KUR-SI-2025',
        'name' => 'Kurikulum SI 2025',
    ]);

    $payload = [
        'semester_id' => $this->semester->id,
        'course_id' => $course->id,
        'study_program_id' => $this->program->id,
        'curriculum_id' => $otherCurriculum->id,
        'class_code' => 'A',
        'capacity' => 30,
        'is_active' => 1,
    ];

    $this->actingAs($this->admin)
        ->post(route('class-offerings.store'), $payload)
        ->assertSessionHasErrors('curriculum_id');

    $payload['curriculum_id'] = $this->curriculum->id;
    $payload['capacity'] = 3;
    $payload['room_id'] = $this->room->id;

    $this->actingAs($this->admin)
        ->post(route('class-offerings.store'), $payload)
        ->assertSessionHasErrors('capacity');

    $payload['capacity'] = 2;

    $this->actingAs($this->admin)
        ->post(route('class-offerings.store'), $payload)
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('class_offerings', [
        'course_id' => $course->id,
        'class_code' => 'A',
        'capacity' => 2,
    ]);
});

test('schedule rejects room offering and lecturer conflicts', function () {
    $courseA = phase4Course($this->program, 'TI101', $this->curriculum);
    $courseB = phase4Course($this->program, 'TI102', $this->curriculum);
    $offeringA = phase4Offering($this->semester, $this->program, $courseA);
    $offeringB = phase4Offering($this->semester, $this->program, $courseB);
    $lecturer = phase4Lecturer($this->program, 'Dosen Jadwal');

    TeachingAssignment::create([
        'class_offering_id' => $offeringA->id,
        'lecturer_id' => $lecturer->id,
        'role' => 'utama',
        'is_active' => true,
    ]);

    TeachingAssignment::create([
        'class_offering_id' => $offeringB->id,
        'lecturer_id' => $lecturer->id,
        'role' => 'utama',
        'is_active' => true,
    ]);

    $payload = [
        'class_offering_id' => $offeringA->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'start_time' => '08:00',
        'end_time' => '10:00',
        'is_active' => 1,
    ];

    $this->actingAs($this->admin)
        ->post(route('schedules.store'), $payload)
        ->assertSessionHasNoErrors();

    $payload['class_offering_id'] = $offeringB->id;

    $this->actingAs($this->admin)
        ->post(route('schedules.store'), $payload)
        ->assertSessionHasErrors('room_id');

    $otherRoom = Room::create(['code' => 'R-102', 'name' => 'Ruang 102', 'capacity' => 30, 'is_active' => true]);
    $payload['room_id'] = $otherRoom->id;

    $this->actingAs($this->admin)
        ->post(route('schedules.store'), $payload)
        ->assertSessionHasErrors('class_offering_id');
});

test('registration workflow creates submits approves and rejects invalid student status', function () {
    $leaveStudent = phase4Student($this->program, '2025001', 'leave', $this->curriculum);

    $this->actingAs($this->admin)
        ->post(route('student-registrations.store'), [
            'student_id' => $leaveStudent->id,
            'semester_id' => $this->semester->id,
        ])
        ->assertSessionHasErrors('student_id');

    $student = phase4Student($this->program, '2025002', 'active', $this->curriculum);

    $this->actingAs($this->admin)
        ->post(route('student-registrations.store'), [
            'student_id' => $student->id,
            'semester_id' => $this->semester->id,
        ])
        ->assertRedirect(route('student-registrations.index'))
        ->assertSessionHasNoErrors();

    $registration = StudentRegistration::where('student_id', $student->id)->first();
    expect($registration->status)->toBe('draft');

    $this->actingAs($this->admin)
        ->post(route('student-registrations.submit', $registration))
        ->assertRedirect();

    expect($registration->fresh()->status)->toBe('submitted');

    $this->actingAs($this->admin)
        ->post(route('student-registrations.approve', $registration))
        ->assertRedirect();

    expect($registration->fresh()->status)->toBe('approved')
        ->and($registration->fresh()->verified_by)->toBe($this->admin->id);
});

test('krs add submit approve generates participant and prints pdf', function () {
    $student = phase4Student($this->program, '2025101', 'active', $this->curriculum);
    $advisor = phase4Lecturer($this->program, 'Dosen Wali Utama');
    $course = phase4Course($this->program, 'TI101', $this->curriculum);
    $offering = phase4Offering($this->semester, $this->program, $course, 'A', 30, $this->curriculum);

    StudentAcademicAdvisor::create([
        'student_id' => $student->id,
        'lecturer_id' => $advisor->id,
        'academic_year_id' => $this->year->id,
        'is_active' => true,
    ]);

    phase4Registration($student, $this->semester, 'approved');

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.store'), [
            'student_id' => $student->id,
            'semester_id' => $this->semester->id,
        ])
        ->assertRedirect();

    $card = StudyPlanCard::where('student_id', $student->id)->first();
    expect($card->academic_advisor_id)->toBe($advisor->id);

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.details.store', $card), [
            'class_offering_id' => $offering->id,
        ])
        ->assertSessionHasNoErrors();

    expect($card->fresh()->total_sks)->toBe(3);

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.submit', $card))
        ->assertSessionHasNoErrors();

    expect($card->fresh()->status)->toBe('submitted');

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.approve', $card))
        ->assertSessionHasNoErrors();

    expect($card->fresh()->status)->toBe('approved');

    $this->assertDatabaseHas('class_participants', [
        'class_offering_id' => $offering->id,
        'student_id' => $student->id,
        'status' => 'active',
    ]);

    $response = $this->actingAs($this->admin)->get(route('study-plan-cards.print', $card));
    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($response->headers->get('content-disposition'))->toContain('.pdf');
});

test('krs rejects duplicate course schedule conflict over sks and full quota', function () {
    $student = phase4Student($this->program, '2025201', 'active', $this->curriculum);
    $advisor = phase4Lecturer($this->program, 'Dosen Wali Validasi');
    phase4Registration($student, $this->semester, 'approved');

    $course = phase4Course($this->program, 'TI101', $this->curriculum);
    $offeringA = phase4Offering($this->semester, $this->program, $course, 'A', 30, $this->curriculum);
    $offeringB = phase4Offering($this->semester, $this->program, $course, 'B', 30, $this->curriculum);
    $otherCourse = phase4Course($this->program, 'TI102', $this->curriculum);
    $offeringConflict = phase4Offering($this->semester, $this->program, $otherCourse, 'A', 30, $this->curriculum);
    $heavyCourse = phase4Course($this->program, 'TI999', $this->curriculum, 25);
    $offeringHeavy = phase4Offering($this->semester, $this->program, $heavyCourse, 'A', 30, $this->curriculum);
    $fullCourse = phase4Course($this->program, 'TI103', $this->curriculum);
    $offeringFull = phase4Offering($this->semester, $this->program, $fullCourse, 'A', 1, $this->curriculum);

    Schedule::create([
        'class_offering_id' => $offeringA->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'start_time' => '08:00:00',
        'end_time' => '10:00:00',
        'is_active' => true,
    ]);

    Schedule::create([
        'class_offering_id' => $offeringConflict->id,
        'room_id' => $this->room->id,
        'day_of_week' => 1,
        'start_time' => '09:00:00',
        'end_time' => '11:00:00',
        'is_active' => true,
    ]);

    $otherStudent = phase4Student($this->program, '2025202', 'active', $this->curriculum);
    ClassParticipant::create([
        'class_offering_id' => $offeringFull->id,
        'student_id' => $otherStudent->id,
        'status' => 'active',
        'enrolled_at' => now(),
    ]);

    $card = StudyPlanCard::create([
        'student_id' => $student->id,
        'semester_id' => $this->semester->id,
        'academic_advisor_id' => $advisor->id,
        'status' => 'draft',
    ]);

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.details.store', $card), ['class_offering_id' => $offeringA->id])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.details.store', $card), ['class_offering_id' => $offeringB->id])
        ->assertSessionHasErrors('class_offering_id');

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.details.store', $card), ['class_offering_id' => $offeringConflict->id])
        ->assertSessionHasErrors('class_offering_id');

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.details.store', $card), ['class_offering_id' => $offeringHeavy->id])
        ->assertSessionHasErrors('total_sks');

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.details.store', $card), ['class_offering_id' => $offeringFull->id])
        ->assertSessionHasErrors('class_offering_id');
});

test('krs approval is restricted to the assigned advisor', function () {
    $ownStudent = phase4Student($this->program, '2025301', 'active', $this->curriculum);
    $otherStudent = phase4Student($this->program, '2025302', 'active', $this->curriculum);
    $course = phase4Course($this->program, 'TI101', $this->curriculum);
    $offering = phase4Offering($this->semester, $this->program, $course, 'A', 30, $this->curriculum);

    $role = phase4RoleWithMenus('dosen', [
        'study-plan-cards.index' => ['read' => true],
        'study-plan-cards.approval' => ['read' => true, 'update' => true],
    ]);

    $advisorUser = User::factory()->create(['role_id' => $role->id]);
    $otherUser = User::factory()->create(['role_id' => $role->id]);
    $advisor = phase4Lecturer($this->program, 'Dosen Wali Sendiri', $advisorUser);
    $otherLecturer = phase4Lecturer($this->program, 'Dosen Lain', $otherUser);

    phase4Registration($ownStudent, $this->semester, 'approved');
    phase4Registration($otherStudent, $this->semester, 'approved');

    $ownCard = phase4SubmittedCard($ownStudent, $this->semester, $offering, $advisor);
    $otherCard = phase4SubmittedCard($otherStudent, $this->semester, $offering, $otherLecturer);

    $this->actingAs($otherUser)
        ->post(route('study-plan-cards.approve', $ownCard))
        ->assertForbidden();

    $this->actingAs($advisorUser)
        ->post(route('study-plan-cards.approve', $ownCard))
        ->assertSessionHasNoErrors();

    expect($ownCard->fresh()->status)->toBe('approved')
        ->and($otherCard->fresh()->status)->toBe('submitted');
});

test('reopening an approved krs drops participants', function () {
    $student = phase4Student($this->program, '2025401', 'active', $this->curriculum);
    $lecturer = phase4Lecturer($this->program, 'Dosen Wali Reopen');
    $course = phase4Course($this->program, 'TI101', $this->curriculum);
    $offering = phase4Offering($this->semester, $this->program, $course, 'A', 30, $this->curriculum);

    phase4Registration($student, $this->semester, 'approved');
    $card = phase4SubmittedCard($student, $this->semester, $offering, $lecturer);

    $this->actingAs($this->admin)
        ->post(route('study-plan-cards.approve', $card))
        ->assertSessionHasNoErrors();

    $role = phase4RoleWithMenus('admin-prodi', [
        'study-plan-cards.index' => ['read' => true],
        'study-plan-cards.approval' => ['read' => true, 'update' => true],
    ]);

    $adminProdi = User::factory()->create([
        'role_id' => $role->id,
        'study_program_id' => $this->program->id,
    ]);

    $this->actingAs($adminProdi)
        ->post(route('study-plan-cards.reopen', $card), ['reason' => 'Salah kelas, perlu revisi'])
        ->assertSessionHasNoErrors();

    expect($card->fresh()->status)->toBe('revised');

    $this->assertDatabaseHas('class_participants', [
        'class_offering_id' => $offering->id,
        'student_id' => $student->id,
        'status' => 'dropped',
    ]);
});

test('academic phase 4 seeder is idempotent grants approval permissions and settings', function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase4Seeder::class);

    expect(Menu::where('slug', 'perkuliahan')->exists())->toBeTrue()
        ->and(Menu::whereIn('slug', [
            'class-offerings.index',
            'teaching-assignments.index',
            'schedules.index',
            'student-registrations.index',
            'study-plan-cards.index',
            'study-plan-cards.approval',
            'class-participants.index',
        ])->count())->toBe(7);

    $menuCount = Menu::count();
    $roleMenuCount = DB::table('role_menu')->count();

    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase4Seeder::class);

    expect(Menu::count())->toBe($menuCount)
        ->and(DB::table('role_menu')->count())->toBe($roleMenuCount);

    $this->assertDatabaseHas('settings', ['key' => 'academic.max_sks_default', 'value' => '24']);

    $adminProdi = Role::where('slug', 'admin-prodi')->first();
    $approvalMenu = $adminProdi->menus()->where('menus.slug', 'study-plan-cards.approval')->first();
    $krsMenu = $adminProdi->menus()->where('menus.slug', 'study-plan-cards.index')->first();

    expect($approvalMenu)->not->toBeNull()
        ->and((bool) $approvalMenu->pivot->can_update)->toBeTrue()
        ->and($krsMenu)->not->toBeNull()
        ->and((bool) $krsMenu->pivot->can_update)->toBeFalse();
});

test('seeded phase 4 menus render in the sidebar', function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase4Seeder::class);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Perkuliahan')
        ->assertSee('Registrasi Semester')
        ->assertSee('Approval KRS');
});
