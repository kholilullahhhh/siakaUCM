<?php

namespace Database\Seeders;

use App\Models\AcademicCalendar;
use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\AssessmentComponent;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\BillingType;
use App\Models\Building;
use App\Models\ClassOffering;
use App\Models\ClassParticipant;
use App\Models\ClassType;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\CoursePrerequisite;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Faculty;
use App\Models\GradeScale;
use App\Models\Lecturer;
use App\Models\PaymentRecord;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentAcademicAdvisor;
use App\Models\StudentAssessment;
use App\Models\StudentBill;
use App\Models\StudentRegistration;
use App\Models\StudyPlanCard;
use App\Models\StudyPlanDetail;
use App\Models\StudyProgram;
use App\Models\TeachingAssignment;
use App\Models\TranscriptSnapshot;
use App\Models\User;
use App\Services\AcademicResultService;
use App\Services\NotificationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Data dummy khusus local/testing untuk melihat dan menguji SIAKA.
 *
 * Seeder ini idempotent untuk data dummy berkode DUMMY / email
 *
 * @example.test dan tidak dirancang untuk production.
 */
class DummyAcademicSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->warn('DummyAcademicSeeder dilewati di production.');

            return;
        }

        $this->call([
            SiaKaRoleSeeder::class,
            AcademicMasterSeeder::class,
            AcademicPhase3Seeder::class,
            AcademicPhase4Seeder::class,
            AcademicPhase5Seeder::class,
            AcademicPhase6Seeder::class,
            AcademicPhase7Seeder::class,
        ]);

        DB::transaction(function () {
            $level = AcademicLevel::firstOrCreate(
                ['code' => 'S1'],
                ['name' => 'Sarjana (Dummy)', 'is_active' => true]
            );

            $facultyTi = Faculty::firstOrCreate(
                ['code' => 'DUMMYFT'],
                ['name' => 'Fakultas Teknik (Dummy)', 'slug' => 'fakultas-teknik-dummy', 'dean_name' => 'Prof. Dummy Teknik', 'is_active' => true]
            );
            $facultySi = Faculty::firstOrCreate(
                ['code' => 'DUMMYFS'],
                ['name' => 'Fakultas Sains (Dummy)', 'slug' => 'fakultas-sains-dummy', 'dean_name' => 'Prof. Dummy Sains', 'is_active' => true]
            );

            $programTi = StudyProgram::firstOrCreate(
                ['code' => 'DUMMYTI'],
                [
                    'faculty_id' => $facultyTi->id,
                    'academic_level_id' => $level->id,
                    'name' => 'Teknik Informatika (Dummy)',
                    'slug' => 'teknik-informatika-dummy',
                    'head_name' => 'Dr. Ketua TI Dummy',
                    'accreditation' => 'Baik (Dummy)',
                    'total_sks_required' => 6,
                    'is_active' => true,
                ]
            );
            $programSi = StudyProgram::firstOrCreate(
                ['code' => 'DUMMYSI'],
                [
                    'faculty_id' => $facultySi->id,
                    'academic_level_id' => $level->id,
                    'name' => 'Sistem Informasi (Dummy)',
                    'slug' => 'sistem-informasi-dummy',
                    'head_name' => 'Dr. Ketua SI Dummy',
                    'accreditation' => 'Baik (Dummy)',
                    'total_sks_required' => 6,
                    'is_active' => true,
                ]
            );

            $year2025 = $this->year('2025/2026', now()->subMonths(8), true);
            $year2026 = $this->year('2026/2027', now()->addMonths(4), false);

            $semester1 = $this->semester($year2025, '2025/2026-GANJIL', 'ganjil', now()->subMonths(8), false);
            $semester2 = $this->semester($year2025, '2025/2026-GENAP', 'genap', now()->subMonths(2), true);
            $semester1->update(['is_active' => false]);
            $semester2->update(['is_active' => true]);

            AcademicCalendar::firstOrCreate(
                ['semester_id' => $semester2->id, 'title' => 'Masa Pengisian KRS (Dummy)'],
                [
                    'event_type' => 'akademik',
                    'start_date' => now()->subWeek()->toDateString(),
                    'end_date' => now()->addWeek()->toDateString(),
                    'description' => 'Jadwal dummy untuk pengujian.',
                    'is_active' => true,
                ]
            );

            $building = Building::firstOrCreate(
                ['code' => 'DUMMYGD'],
                ['name' => 'Gedung Dummy', 'location' => 'Kampus Dummy', 'is_active' => true]
            );
            $room101 = Room::firstOrCreate(
                ['code' => 'DUMMY101'],
                ['building_id' => $building->id, 'name' => 'Ruang Dummy 101', 'capacity' => 30, 'floor' => '1', 'is_active' => true]
            );
            $room102 = Room::firstOrCreate(
                ['code' => 'DUMMY102'],
                ['building_id' => $building->id, 'name' => 'Ruang Dummy 102', 'capacity' => 25, 'floor' => '1', 'is_active' => true]
            );
            $classType = ClassType::firstOrCreate(
                ['code' => 'DUMMYREG'],
                ['name' => 'Reguler (Dummy)', 'is_active' => true]
            );

            $curriculumTi = Curriculum::firstOrCreate(
                ['code' => 'DUMMY-KUR-TI-2025'],
                [
                    'study_program_id' => $programTi->id,
                    'academic_year_id' => $year2025->id,
                    'name' => 'Kurikulum TI Dummy 2025',
                    'is_active' => true,
                ]
            );
            $curriculumSi = Curriculum::firstOrCreate(
                ['code' => 'DUMMY-KUR-SI-2025'],
                [
                    'study_program_id' => $programSi->id,
                    'academic_year_id' => $year2025->id,
                    'name' => 'Kurikulum SI Dummy 2025',
                    'is_active' => true,
                ]
            );

            $courseAlgo = $this->course($programTi, 'DUMMYTI101', 'Algoritma Pemrograman (Dummy)', $curriculumTi, 3);
            $courseData = $this->course($programTi, 'DUMMYTI102', 'Struktur Data (Dummy)', $curriculumTi, 3);
            $courseDb = $this->course($programTi, 'DUMMYTI103', 'Basis Data (Dummy)', $curriculumTi, 3);
            $courseSi = $this->course($programSi, 'DUMMYSI101', 'Pengantar Sistem Informasi (Dummy)', $curriculumSi, 3);

            CoursePrerequisite::firstOrCreate(
                ['course_id' => $courseData->id, 'prerequisite_course_id' => $courseAlgo->id],
                ['minimum_grade' => 'C']
            );

            $dosenUser1 = $this->dummyUser('dummy.dosen1@example.test', 'Dosen Dummy Satu', 'dosen', $facultyTi->id, $programTi->id);
            $dosenUser2 = $this->dummyUser('dummy.dosen2@example.test', 'Dosen Dummy Dua', 'dosen', $facultyTi->id, $programTi->id);
            $dosenUser3 = $this->dummyUser('dummy.dosen3@example.test', 'Dosen Dummy Tiga', 'dosen', $facultySi->id, $programSi->id);
            $mahasiswaUser1 = $this->dummyUser('dummy.mahasiswa1@example.test', 'Mahasiswa Dummy Satu', 'mahasiswa');
            $mahasiswaUser2 = $this->dummyUser('dummy.mahasiswa2@example.test', 'Mahasiswa Dummy Dua', 'mahasiswa');
            $mahasiswaUser3 = $this->dummyUser('dummy.mahasiswa3@example.test', 'Mahasiswa Dummy Tiga', 'mahasiswa');

            $lecturer1 = Lecturer::firstOrCreate(
                ['email' => 'dummy.dosen1@example.test'],
                [
                    'user_id' => $dosenUser1->id,
                    'nidn' => '9900000001',
                    'nip' => '990000000000000001',
                    'name' => 'Dr. Dosen Dummy Satu',
                    'phone' => '081200000001',
                    'study_program_id' => $programTi->id,
                    'academic_position' => 'Lektor (Dummy)',
                    'employment_status' => 'Tetap (Dummy)',
                    'is_active' => true,
                ]
            );
            $lecturer2 = Lecturer::firstOrCreate(
                ['email' => 'dummy.dosen2@example.test'],
                [
                    'user_id' => $dosenUser2->id,
                    'nidn' => '9900000002',
                    'name' => 'Dr. Dosen Dummy Dua',
                    'phone' => '081200000002',
                    'study_program_id' => $programTi->id,
                    'academic_position' => 'Asisten Ahli (Dummy)',
                    'employment_status' => 'Tetap (Dummy)',
                    'is_active' => true,
                ]
            );
            $lecturer3 = Lecturer::firstOrCreate(
                ['email' => 'dummy.dosen3@example.test'],
                [
                    'user_id' => $dosenUser3->id,
                    'nidn' => '9900000003',
                    'name' => 'Dr. Dosen Dummy Tiga',
                    'phone' => '081200000003',
                    'study_program_id' => $programSi->id,
                    'academic_position' => 'Lektor (Dummy)',
                    'employment_status' => 'Tetap (Dummy)',
                    'is_active' => true,
                ]
            );

            $student1 = $this->student($programTi, 'DUMMY2025001', 'Andi Dummy', $curriculumTi, $mahasiswaUser1, 2025);
            $student2 = $this->student($programTi, 'DUMMY2025002', 'Budi Dummy', $curriculumTi, $mahasiswaUser2, 2025);
            $student3 = $this->student($programTi, 'DUMMY2025003', 'Citra Dummy', $curriculumTi, $mahasiswaUser3, 2025);
            $student4 = $this->student($programTi, 'DUMMY2024004', 'Dewi Dummy', $curriculumTi, null, 2024);
            $student5 = $this->student($programSi, 'DUMMY2025005', 'Eko Dummy', $curriculumSi, null, 2025);
            $student6 = $this->student($programSi, 'DUMMY2024006', 'Fitri Dummy', $curriculumSi, null, 2024, 'leave');

            foreach ([$student1, $student2, $student3, $student4] as $student) {
                StudentAcademicAdvisor::firstOrCreate(
                    ['student_id' => $student->id, 'academic_year_id' => $year2025->id],
                    ['lecturer_id' => $lecturer1->id, 'is_active' => true, 'assigned_by' => $dosenUser1->id]
                );
            }
            StudentAcademicAdvisor::firstOrCreate(
                ['student_id' => $student5->id, 'academic_year_id' => $year2025->id],
                ['lecturer_id' => $lecturer3->id, 'is_active' => true, 'assigned_by' => $dosenUser3->id]
            );

            // Penawaran selesai semester 1 untuk nilai.
            $offeringAlgoOld = $this->offering($semester1, $programTi, $courseAlgo, $curriculumTi, 'A', $room101, $classType, $lecturer1);
            $offeringDataOld = $this->offering($semester1, $programTi, $courseData, $curriculumTi, 'A', $room102, $classType, $lecturer2);

            // Penawaran berjalan semester 2 untuk KRS/presensi/gradebook.
            $offeringAlgo = $this->offering($semester2, $programTi, $courseAlgo, $curriculumTi, 'A', $room101, $classType, $lecturer1);
            $offeringAlgoB = $this->offering($semester2, $programTi, $courseAlgo, $curriculumTi, 'B', $room102, $classType, $lecturer2);
            $offeringData = $this->offering($semester2, $programTi, $courseData, $curriculumTi, 'A', $room102, $classType, $lecturer2);
            $offeringDb = $this->offering($semester2, $programTi, $courseDb, $curriculumTi, 'A', $room101, $classType, $lecturer1);
            $offeringSi = $this->offering($semester2, $programSi, $courseSi, $curriculumSi, 'A', $room101, $classType, $lecturer3);

            $this->schedule($offeringAlgo, $room101, 1, '08:00:00', '10:00:00');
            $this->schedule($offeringAlgoB, $room102, 2, '08:00:00', '10:00:00');
            $this->schedule($offeringData, $room102, 3, '10:00:00', '12:00:00');
            $this->schedule($offeringDb, $room101, 4, '13:00:00', '15:00:00');
            $this->schedule($offeringSi, $room101, 5, '08:00:00', '10:00:00');

            $this->registration($student1, $semester2, 'approved');
            $this->registration($student2, $semester2, 'approved');
            $this->registration($student3, $semester2, 'submitted');
            $this->registration($student4, $semester2, 'draft');
            $this->registration($student5, $semester2, 'approved');
            $this->registration($student1, $semester1, 'approved');
            $this->registration($student2, $semester1, 'approved');

            $card1 = $this->studyPlan($student1, $semester2, $lecturer1, 'approved', [
                $offeringAlgo,
                $offeringDb,
            ]);
            $card2 = $this->studyPlan($student2, $semester2, $lecturer1, 'submitted', [
                $offeringData,
            ]);
            $card3 = $this->studyPlan($student3, $semester2, $lecturer1, 'draft', [
                $offeringAlgoB,
            ]);
            $this->studyPlan($student5, $semester2, $lecturer3, 'approved', [
                $offeringSi,
            ]);

            foreach ([$card1, $card3] as $card) {
                foreach ($card->details()->where('status', 'active')->get() as $detail) {
                    ClassParticipant::firstOrCreate(
                        ['class_offering_id' => $detail->class_offering_id, 'student_id' => $card->student_id],
                        ['status' => 'active', 'enrolled_at' => now()->subWeek()]
                    );
                }
            }
            $siCard = StudyPlanCard::where('student_id', $student5->id)->where('semester_id', $semester2->id)->first();
            foreach ($siCard->details()->where('status', 'active')->get() as $detail) {
                ClassParticipant::firstOrCreate(
                    ['class_offering_id' => $detail->class_offering_id, 'student_id' => $student5->id],
                    ['status' => 'active', 'enrolled_at' => now()->subWeek()]
                );
            }

            $this->attendance($offeringAlgo, $semester2, [
                [$student1, 'hadir'],
                [$student2, 'hadir'],
                [$student3, 'izin'],
            ]);

            $this->completedGrades($student1, $offeringAlgoOld, $courseAlgo, $semester1, [90, 85, 80]);
            $this->completedGrades($student1, $offeringDataOld, $courseData, $semester1, [75, 80, 70]);
            $this->completedGrades($student2, $offeringAlgoOld, $courseAlgo, $semester1, [70, 75, 72]);

            $this->components($offeringAlgo);
            $this->components($offeringData);
            $this->components($offeringDb);
            $this->components($offeringSi);

            $resultService = app(AcademicResultService::class);
            $resultService->computeFor($student1, $semester1);
            $resultService->publish($student1, $semester1);
            $resultService->computeFor($student2, $semester1);
            $resultService->publish($student2, $semester1);

            $adminUser = User::where('email', 'superadmin@gmail.com')->first() ?? $dosenUser1;
            if (! TranscriptSnapshot::where('student_id', $student1->id)->exists()) {
                $resultService->createSnapshot($student1->fresh(['studyProgram.faculty']), $adminUser->id);
            }

            $billingUkt = BillingType::firstOrCreate(
                ['code' => 'DUMMYUKT'],
                ['name' => 'UKT (Dummy)', 'default_amount' => 1500000, 'is_active' => true]
            );
            $billingLab = BillingType::firstOrCreate(
                ['code' => 'DUMMYLAB'],
                ['name' => 'Laboratorium (Dummy)', 'default_amount' => 250000, 'is_active' => true]
            );

            $bill1 = $this->bill($student1, $semester2, $billingUkt, 1500000, 'paid');
            $bill2 = $this->bill($student2, $semester2, $billingUkt, 1500000, 'partial');
            $bill3 = $this->bill($student3, $semester2, $billingUkt, 1500000, 'unpaid');
            $bill5 = $this->bill($student5, $semester2, $billingLab, 250000, 'waived');

            Storage::disk('local')->put('payment-proofs/dummy-bukti-pembayaran.txt', "Bukti pembayaran dummy untuk pengujian.\n");
            $this->payment($bill1, 1500000, 'verified', 'DUMMY-REF-PAID-001');
            $this->payment($bill2, 500000, 'verified', 'DUMMY-REF-PARTIAL-001');
            $this->payment($bill2, 250000, 'pending', 'DUMMY-REF-PENDING-001');

            $notificationService = app(NotificationService::class);
            $announcementAll = Announcement::firstOrCreate(
                ['slug' => 'pengumuman-dummy-semua'],
                [
                    'title' => 'Pengumuman Dummy untuk Semua',
                    'content' => 'Ini pengumuman dummy untuk pengujian target semua pengguna.',
                    'audience_scope' => 'all',
                    'publish_start' => now()->subDay(),
                    'is_active' => true,
                    'created_by' => $adminUser->id,
                ]
            );
            $announcementProgram = Announcement::firstOrCreate(
                ['slug' => 'pengumuman-dummy-ti'],
                [
                    'title' => 'Pengumuman Dummy Prodi TI',
                    'content' => 'Ini pengumuman dummy khusus Teknik Informatika.',
                    'audience_scope' => 'study_program',
                    'publish_start' => now()->subDay(),
                    'is_active' => true,
                    'created_by' => $adminUser->id,
                ]
            );
            $announcementProgram->targets()->firstOrCreate([
                'target_type' => 'study_program',
                'target_id' => $programTi->id,
            ]);

            foreach ([$student1, $student2, $student3] as $student) {
                $notificationService->notifyStudent(
                    $student,
                    'Pengumuman Dummy Prodi TI',
                    $announcementProgram->title,
                    'announcement',
                    ['announcement_id' => $announcementProgram->id]
                );
            }
        });

        $this->command->info('Dummy SIAKA berhasil dibuat (idempotent).');
        $this->command->warn('Data ini hanya untuk local/testing dan berlabel Dummy.');
        $this->command->info('Login dummy: dummy.dosen1@example.test / password');
        $this->command->info('Login dummy: dummy.mahasiswa1@example.test / password');
    }

    protected function year(string $code, $start, bool $active): AcademicYear
    {
        return AcademicYear::firstOrCreate(
            ['code' => $code],
            [
                'name' => 'Tahun Akademik '.$code.($code === '2025/2026' ? ' (Dummy)' : ''),
                'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->addYear()->subDay()->toDateString(),
                'is_active' => $active,
            ]
        );
    }

    protected function semester(AcademicYear $year, string $code, string $type, $start, bool $active): Semester
    {
        return Semester::firstOrCreate(
            ['code' => $code],
            [
                'academic_year_id' => $year->id,
                'name' => 'Semester '.$code.' (Dummy)',
                'type' => $type,
                'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->addMonths(5)->toDateString(),
                'registration_start' => $start->copy()->subWeek()->toDateString(),
                'registration_end' => $start->copy()->addMonths(5)->toDateString(),
                'krs_start' => $start->copy()->subWeek()->toDateString(),
                'krs_end' => $start->copy()->addMonths(5)->toDateString(),
                'is_active' => $active,
            ]
        );
    }

    protected function course(StudyProgram $program, string $code, string $name, Curriculum $curriculum, int $sks): Course
    {
        $course = Course::firstOrCreate(
            ['code' => $code],
            [
                'study_program_id' => $program->id,
                'name' => $name,
                'sks' => $sks,
                'semester_recommended' => 1,
                'type' => 'wajib',
                'description' => 'Mata kuliah dummy untuk pengujian.',
                'is_active' => true,
            ]
        );

        CurriculumCourse::firstOrCreate(
            ['curriculum_id' => $curriculum->id, 'course_id' => $course->id],
            ['semester_no' => 1, 'is_required' => true, 'is_active' => true]
        );

        return $course;
    }

    protected function dummyUser(string $email, string $name, string $roleSlug, ?int $facultyId = null, ?int $studyProgramId = null): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => strtoupper($name),
                'password' => Hash::make('password'),
                'role_id' => $role->id,
                'faculty_id' => $facultyId,
                'study_program_id' => $studyProgramId,
            ]
        );
    }

    protected function student(StudyProgram $program, string $nim, string $name, Curriculum $curriculum, ?User $user, int $entryYear, string $status = 'active'): Student
    {
        return Student::firstOrCreate(
            ['nim' => $nim],
            [
                'user_id' => $user?->id,
                'name' => $name,
                'birth_place' => 'Makassar (Dummy)',
                'birth_date' => '2005-01-01',
                'gender' => 'L',
                'address' => 'Alamat dummy untuk pengujian',
                'email' => strtolower(str_replace(' ', '.', $name)).'@example.test',
                'phone' => '081200000000',
                'study_program_id' => $program->id,
                'curriculum_id' => $curriculum->id,
                'entry_year' => $entryYear,
                'admission_path' => 'Dummy',
                'entry_date' => $entryYear.'-08-01',
                'status' => $status,
            ]
        );
    }

    protected function offering(Semester $semester, StudyProgram $program, Course $course, Curriculum $curriculum, string $classCode, Room $room, ClassType $classType, Lecturer $lecturer): ClassOffering
    {
        $offering = ClassOffering::firstOrCreate(
            [
                'semester_id' => $semester->id,
                'course_id' => $course->id,
                'study_program_id' => $program->id,
                'class_code' => $classCode,
            ],
            [
                'curriculum_id' => $curriculum->id,
                'class_type_id' => $classType->id,
                'capacity' => 30,
                'room_id' => $room->id,
                'is_active' => true,
            ]
        );

        TeachingAssignment::firstOrCreate(
            [
                'class_offering_id' => $offering->id,
                'lecturer_id' => $lecturer->id,
                'role' => 'utama',
            ],
            ['is_active' => true]
        );

        return $offering;
    }

    protected function schedule(ClassOffering $offering, Room $room, int $day, string $start, string $end): void
    {
        Schedule::firstOrCreate(
            [
                'class_offering_id' => $offering->id,
                'room_id' => $room->id,
                'day_of_week' => $day,
                'start_time' => $start,
            ],
            ['end_time' => $end, 'is_active' => true]
        );
    }

    protected function registration(Student $student, Semester $semester, string $status): StudentRegistration
    {
        return StudentRegistration::firstOrCreate(
            ['student_id' => $student->id, 'semester_id' => $semester->id],
            [
                'status' => $status,
                'registered_at' => $status === 'draft' ? null : now()->subWeek(),
                'notes' => 'Registrasi dummy untuk pengujian.',
            ]
        );
    }

    protected function studyPlan(Student $student, Semester $semester, Lecturer $advisor, string $status, array $offerings): StudyPlanCard
    {
        $card = StudyPlanCard::firstOrCreate(
            ['student_id' => $student->id, 'semester_id' => $semester->id],
            [
                'academic_advisor_id' => $advisor->id,
                'status' => $status,
                'total_sks' => collect($offerings)->sum(fn ($offering) => (int) $offering->course->sks),
                'submitted_at' => in_array($status, ['submitted', 'approved'], true) ? now()->subDays(2) : null,
                'reviewed_by' => $status === 'approved' ? $advisor->user_id : null,
                'reviewed_at' => $status === 'approved' ? now()->subDay() : null,
            ]
        );

        foreach ($offerings as $offering) {
            StudyPlanDetail::firstOrCreate(
                ['study_plan_card_id' => $card->id, 'class_offering_id' => $offering->id],
                ['sks_snapshot' => (int) $offering->course->sks, 'status' => 'active']
            );
        }

        return $card;
    }

    protected function attendance(ClassOffering $offering, Semester $semester, array $records): void
    {
        $session = AttendanceSession::firstOrCreate(
            ['class_offering_id' => $offering->id, 'meeting_no' => 1],
            [
                'session_date' => now()->subWeek()->toDateString(),
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'topic' => 'Pertemuan dummy 1',
                'status' => 'closed',
            ]
        );

        foreach ($records as [$student, $status]) {
            Attendance::firstOrCreate(
                ['attendance_session_id' => $session->id, 'student_id' => $student->id],
                ['status' => $status, 'note' => 'Catatan dummy']
            );
        }
    }

    protected function components(ClassOffering $offering): array
    {
        $components = [];

        foreach ([
            ['Tugas Dummy', 'tugas', 20, 1],
            ['UTS Dummy', 'uts', 30, 2],
            ['UAS Dummy', 'uas', 50, 3],
        ] as [$name, $type, $weight, $order]) {
            $components[] = AssessmentComponent::firstOrCreate(
                ['class_offering_id' => $offering->id, 'name' => $name],
                ['type' => $type, 'weight' => $weight, 'max_score' => 100, 'sort_order' => $order, 'is_active' => true]
            );
        }

        return $components;
    }

    protected function completedGrades(Student $student, ClassOffering $offering, Course $course, Semester $semester, array $scores): void
    {
        [$tugas, $uts, $uas] = $this->components($offering);

        foreach ([[$tugas, $scores[0]], [$uts, $scores[1]], [$uas, $scores[2]]] as [$component, $score]) {
            StudentAssessment::firstOrCreate(
                ['assessment_component_id' => $component->id, 'student_id' => $student->id],
                ['score' => $score, 'note' => 'Nilai dummy', 'graded_at' => now()->subWeek()]
            );
        }

        $finalScore = round(($scores[0] * 0.20) + ($scores[1] * 0.30) + ($scores[2] * 0.50), 2);
        $scale = GradeScale::findForScore($finalScore);

        CourseGrade::firstOrCreate(
            ['student_id' => $student->id, 'class_offering_id' => $offering->id],
            [
                'semester_id' => $semester->id,
                'course_id' => $course->id,
                'course_code_snapshot' => $course->code,
                'course_name_snapshot' => $course->name,
                'sks_snapshot' => $course->sks,
                'final_score' => $finalScore,
                'letter_grade' => $scale?->letter,
                'grade_point' => $scale?->grade_point,
                'status' => 'published',
                'finalized_at' => now()->subWeek(),
                'published_at' => now()->subWeek(),
            ]
        );
    }

    protected function bill(Student $student, Semester $semester, BillingType $type, float $amount, string $status): StudentBill
    {
        return StudentBill::firstOrCreate(
            [
                'student_id' => $student->id,
                'semester_id' => $semester->id,
                'billing_type_id' => $type->id,
            ],
            [
                'amount' => $amount,
                'due_date' => now()->addMonth()->toDateString(),
                'status' => $status,
                'description' => 'Tagihan dummy untuk pengujian.',
            ]
        );
    }

    protected function payment(StudentBill $bill, float $amount, string $status, string $reference): PaymentRecord
    {
        return PaymentRecord::firstOrCreate(
            ['reference_no' => $reference],
            [
                'student_bill_id' => $bill->id,
                'amount' => $amount,
                'paid_at' => now()->subDay(),
                'method' => 'Transfer Dummy',
                'proof_path' => 'payment-proofs/dummy-bukti-pembayaran.txt',
                'status' => $status,
                'verified_at' => $status === 'verified' ? now()->subDay() : null,
                'notes' => 'Pembayaran dummy untuk pengujian.',
            ]
        );
    }
}
