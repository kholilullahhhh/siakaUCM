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
use App\Models\CampusFacility;
use App\Models\ClassOffering;
use App\Models\ClassParticipant;
use App\Models\ClassType;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\CoursePrerequisite;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Faculty;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use App\Models\GradeScale;
use App\Models\HeroSlide;
use App\Models\LandingPage;
use App\Models\LandingStat;
use App\Models\Lecturer;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\OrganizationAppointment;
use App\Models\OrganizationPeriod;
use App\Models\OrganizationPerson;
use App\Models\OrganizationPosition;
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
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

            // --- Demo landing expansion: 5 fakultas / 10 program studi (lokal saja) ---
            $facultyTi->update(['description' => 'Fakultas Teknik menyelenggarakan pendidikan dan penelitian di bidang keteknikan, termasuk informatika dan sistem informasi, untuk mengembangkan kompetensi teknis dan pemecahan masalah.']);
            $facultySi->update(['description' => 'Fakultas Sains menyelenggarakan pendidikan dan penelitian di bidang sains dan teknologi informasi yang mendukung pengembangan ilmu pengetahuan terapan.']);
            $programTi->update(['description' => 'Program Studi Teknik Informatika mempelajari pengembangan perangkat lunak, sistem cerdas, jaringan, dan pengolahan data untuk berbagai kebutuhan teknologi informasi.']);
            $programSi->update(['description' => 'Program Studi Sistem Informasi mempelajari perancangan dan pengelolaan sistem informasi untuk mendukung proses bisnis dan pengambilan keputusan organisasi.']);

            $facultyEk = Faculty::firstOrCreate(
                ['code' => 'DUMMYFE'],
                ['name' => 'Fakultas Ekonomi', 'slug' => 'fakultas-ekonomi', 'description' => 'Fakultas Ekonomi menyelenggarakan pendidikan di bidang ekonomi dan bisnis, termasuk akuntansi dan manajemen, untuk mengembangkan pemahaman pengelolaan sumber daya dan organisasi.', 'dean_name' => 'Prof. Dr. Dewi Anggraini (Dummy)', 'is_active' => true]
            );
            $facultyHk = Faculty::firstOrCreate(
                ['code' => 'DUMMYFH'],
                ['name' => 'Fakultas Hukum', 'slug' => 'fakultas-hukum', 'description' => 'Fakultas Hukum menyelenggarakan pendidikan di bidang ilmu hukum untuk mengembangkan pemahaman peraturan perundang-undangan, keadilan, dan pelayanan hukum bagi masyarakat.', 'dean_name' => 'Dr. Bambang Sutrisno (Dummy)', 'is_active' => true]
            );
            $facultyKg = Faculty::firstOrCreate(
                ['code' => 'DUMMYFK'],
                ['name' => 'Fakultas Keguruan dan Ilmu Pendidikan', 'slug' => 'fakultas-keguruan-dan-ilmu-pendidikan', 'description' => 'Fakultas Keguruan dan Ilmu Pendidikan menyelenggarakan pendidikan tenaga pendidik yang berorientasi pada pembelajaran, kurikulum, dan pengembangan peserta didik.', 'dean_name' => 'Prof. Dr. Sitti Rahmawati (Dummy)', 'is_active' => true]
            );

            $levelD3 = AcademicLevel::firstOrCreate(
                ['code' => 'D3'],
                ['name' => 'Diploma (Dummy)', 'is_active' => true]
            );

            $demoPrograms = [
                ['DUMMYTS', 'Teknik Sipil', 'teknik-sipil', $facultyTi, $level, 'Dr. Ketua Sipil (Dummy)', 'Program Studi Teknik Sipil mempelajari perencanaan, perancangan, dan pelaksanaan pembangunan infrastruktur seperti jalan, jembatan, dan bangunan.'],
                ['DUMMYTE', 'Teknik Elektro', 'teknik-elektro', $facultyTi, $level, 'Dr. Ketua Elektro (Dummy)', 'Program Studi Teknik Elektro mempelajari sistem tenaga listrik, elektronika, dan kendali yang digunakan dalam berbagai teknologi modern.'],
                ['DUMMYTK', 'Teknik Komputer', 'teknik-komputer', $facultyTi, $levelD3, 'Ketua Komputer (Dummy)', 'Program Studi Teknik Komputer (Diploma) mempelajari perakitan, jaringan, dan dukungan teknis perangkat keras dan perangkat lunak komputer.'],
                ['DUMMYST', 'Statistika', 'statistika', $facultySi, $level, 'Dr. Ketua Statistika (Dummy)', 'Program Studi Statistika mempelajari pengumpulan, pengolahan, dan analisis data sebagai dasar pengambilan keputusan berbasis bukti.'],
                ['DUMMYAK', 'Akuntansi', 'akuntansi', $facultyEk, $level, 'Dr. Ketua Akuntansi (Dummy)', 'Program Studi Akuntansi mempelajari pencatatan, pelaporan, dan analisis keuangan untuk kebutuhan organisasi dan bisnis.'],
                ['DUMMYMJ', 'Manajemen', 'manajemen', $facultyEk, $level, 'Dr. Ketua Manajemen (Dummy)', 'Program Studi Manajemen mempelajari pengelolaan organisasi, sumber daya manusia, dan strategi bisnis secara efektif dan bertanggung jawab.'],
                ['DUMMYIH', 'Ilmu Hukum', 'ilmu-hukum', $facultyHk, $level, 'Dr. Ketua Ilmu Hukum (Dummy)', 'Program Studi Ilmu Hukum mempelajari sistem hukum nasional, hak dan kewajiban warga negara, serta praktik penyelesaian perkara.'],
                ['DUMMYPI', 'Pendidikan Bahasa Inggris', 'pendidikan-bahasa-inggris', $facultyKg, $level, 'Dr. Ketua Pendidikan Bahasa Inggris (Dummy)', 'Program Studi Pendidikan Bahasa Inggris menyiapkan calon pendidik bahasa Inggris yang kompeten dalam pembelajaran dan pengajaran bahasa.'],
            ];

            foreach ($demoPrograms as [$code, $name, $slug, $faculty, $programLevel, $head, $description]) {
                StudyProgram::firstOrCreate(
                    ['code' => $code],
                    [
                        'faculty_id' => $faculty->id,
                        'academic_level_id' => $programLevel->id,
                        'name' => $name,
                        'slug' => $slug,
                        'head_name' => $head,
                        'accreditation' => 'Baik (Dummy)',
                        'total_sks_required' => $programLevel->code === 'D3' ? 110 : 144,
                        'description' => $description,
                        'is_active' => true,
                    ]
                );
            }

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

            // Demo landing: tambahan dosen & mahasiswa agar statistik lokal terisi.
            for ($i = 4; $i <= 24; $i++) {
                $dosenUser = $this->dummyUser("dummy.dosen{$i}@example.test", "Dosen Dummy {$i}", 'dosen', $i % 2 ? $facultyTi->id : $facultySi->id, $i % 2 ? $programTi->id : $programSi->id);
                Lecturer::firstOrCreate(
                    ['email' => "dummy.dosen{$i}@example.test"],
                    [
                        'user_id' => $dosenUser->id,
                        'nidn' => '99000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                        'name' => "Dr. Dosen Dummy {$i}",
                        'phone' => '0812000000'.$i,
                        'study_program_id' => $i % 2 ? $programTi->id : $programSi->id,
                        'academic_position' => 'Lektor (Dummy)',
                        'employment_status' => 'Tetap (Dummy)',
                        'is_active' => true,
                    ]
                );
            }

            for ($n = 7; $n <= 120; $n++) {
                $entryYear = [2023, 2024, 2025][$n % 3];
                $this->student(
                    $n % 2 ? $programTi : $programSi,
                    sprintf('DUMMY%d%03d', $entryYear, $n),
                    "Mahasiswa Dummy {$n}",
                    $n % 2 ? $curriculumTi : $curriculumSi,
                    null,
                    $entryYear
                );
            }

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

            $this->seedLandingDemo();
        });

        $this->command->info('Dummy SIAKA berhasil dibuat (idempotent).');
        $this->command->warn('Data ini hanya untuk local/testing dan berlabel Dummy.');
        $this->command->info('Login dummy: dummy.dosen1@example.test / password');
        $this->command->info('Login dummy: dummy.mahasiswa1@example.test / password');
    }

    protected function seedLandingDemo(): void
    {
        // Konten demo landing untuk pratinjau tampilan lokal. Seluruh teks
        // bersifat generik-institusional (tanpa klaim faktual spesifik) dan
        // halaman menampilkan banner mode demo pada environment lokal.
        $demoImage = function (string $file): string {
            $target = 'demo/'.$file;
            if (! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->makeDirectory('demo');
                File::copy(public_path('assets/img/landing/'.$file), storage_path('app/public/'.$target));
            }

            return $target;
        };

        $bridge = $demoImage('hero-01-jembatan-kampus.webp');
        $lecture = $demoImage('hero-02-ruang-kuliah.webp');
        $library = $demoImage('profil-utama-perpustakaan.webp');
        $books = $demoImage('kehidupan-buku-terbuka.webp');

        $pages = [
            'profil' => ['Profil Universitas', 'Mengenal Universitas Cokroaminoto Makassar', <<<'HTML'
<p>Universitas Cokroaminoto Makassar adalah perguruan tinggi yang berdomisili di Makassar, Sulawesi Selatan. Universitas menyelenggarakan pendidikan tinggi berdasarkan nilai-nilai keislaman dan semangat kewirausahaan, serta berkomitmen mengembangkan ilmu pengetahuan melalui pendidikan, penelitian, dan pengabdian kepada masyarakat.</p>
<p>Saat ini Universitas Cokroaminoto Makassar menyelenggarakan pendidikan melalui lima fakultas dengan sepuluh program studi. Sivitas akademika terdiri atas dosen, mahasiswa, dan tenaga kependidikan yang bersama-sama membangun lingkungan belajar yang kondusif, berintegritas, dan berorientasi pada kemajuan masyarakat Sulawesi Selatan dan Indonesia timur.</p>
<p>Sebagai institusi pendidikan tinggi, universitas terus mengembangkan kualitas pembelajaran, penelitian, dan kerja sama dengan berbagai pihak. Informasi mengenai profil, fakultas, program studi, struktur organisasi, berita, galeri, fasilitas, dan kontak resmi kampus dapat diakses melalui portal ini.</p>
HTML],
            'sejarah' => ['Sejarah Universitas', 'Perjalanan Universitas Cokroaminoto Makassar', <<<'HTML'
<p>Universitas Cokroaminoto Makassar tumbuh bersama semangat masyarakat Sulawesi Selatan untuk menghadirkan pendidikan tinggi yang berkualitas dan membumi. Berawal dari kebutuhan akan perguruan tinggi yang dekat dengan masyarakat, universitas mengembangkan diri secara bertahap melalui penyelenggaraan pendidikan, penelitian, dan pengabdian kepada masyarakat.</p>
<p>Dalam perjalanannya, universitas memperluas cakupan keilmuan melalui pendirian fakultas dan program studi yang menjawab kebutuhan zaman, memperkuat tata kelola, serta membangun budaya akademik yang menjunjung nilai-nilai keislaman, integritas, dan semangat kewirausahaan.</p>
<p>Hingga kini, Universitas Cokroaminoto Makassar terus berkomitmen menjadi perguruan tinggi yang berkontribusi bagi pembangunan daerah dan nasional melalui lulusan yang kompeten serta kegiatan penelitian dan pengabdian yang bermanfaat bagi masyarakat.</p>
HTML],
            'visi-misi' => ['Visi dan Misi', 'Arah pengembangan institusi', <<<'HTML'
<p><strong>Visi:</strong> Menjadi perguruan tinggi yang unggul dalam pendidikan, penelitian, dan pengabdian kepada masyarakat dengan nilai-nilai keislaman dan semangat kewirausahaan.</p>
<p><strong>Misi:</strong></p>
<ul>
<li>Menyelenggarakan pendidikan tinggi yang berkualitas dan berkarakter Islami untuk menghasilkan lulusan yang kompeten dan berintegritas.</li>
<li>Mengembangkan penelitian dan inovasi yang bermanfaat bagi ilmu pengetahuan, pembangunan daerah, dan kesejahteraan masyarakat.</li>
<li>Melaksanakan pengabdian kepada masyarakat melalui penerapan ilmu pengetahuan dan teknologi secara nyata.</li>
<li>Menjalin kerja sama yang luas dengan pemerintah, dunia usaha, dan masyarakat untuk memperkuat Tri Dharma perguruan tinggi.</li>
</ul>
HTML],
            'tentang' => ['Tentang Kami', 'Mengenal Universitas Cokroaminoto Makassar', <<<'HTML'
<p>Universitas Cokroaminoto Makassar adalah perguruan tinggi yang berdomisili di Makassar dan menyelenggarakan pendidikan tinggi bagi masyarakat Sulawesi Selatan dan Indonesia.</p>
<p>Universitas menyelenggarakan pendidikan melalui lima fakultas dengan sepuluh program studi, didukung oleh dosen dan tenaga kependidikan. Kegiatan kampus meliputi perkuliahan, penelitian, pengabdian kepada masyarakat, dan aktivitas kemahasiswaan yang membentuk lingkungan belajar yang aktif dan kondusif.</p>
<p>Portal ini merupakan media informasi resmi kampus. Pengunjung dapat menjelajahi profil universitas, fakultas dan program studi, struktur organisasi, berita dan galeri kegiatan, fasilitas kampus, serta informasi kontak melalui menu yang tersedia.</p>
HTML],
            'sambutan' => ['Sambutan Rektor', null, <<<'HTML'
<p>Selamat datang di portal resmi Universitas Cokroaminoto Makassar.</p>
<p>Portal ini dihadirkan sebagai media informasi kampus yang memuat profil universitas, fakultas dan program studi, struktur organisasi, berita dan kegiatan, serta layanan informasi bagi sivitas akademika dan masyarakat. Kami berharap kehadiran portal ini memudahkan pengunjung memperoleh informasi resmi kampus secara cepat dan terpercaya.</p>
<p>Terima kasih atas kunjungan Anda. Mari bersama-sama membangun pendidikan tinggi yang unggul, berkarakter, dan bermanfaat bagi masyarakat.</p>
HTML],
            'penelitian-pengabdian' => ['Penelitian dan Pengabdian kepada Masyarakat', 'Peran universitas dalam pengembangan ilmu pengetahuan dan pemberdayaan masyarakat', <<<'HTML'
<p>Penelitian dan pengabdian kepada masyarakat merupakan bagian dari Tri Dharma perguruan tinggi yang dijalankan universitas bersama dengan penyelenggaraan pendidikan.</p>
<p>Melalui kegiatan penelitian, dosen dan mahasiswa mengembangkan ilmu pengetahuan dan teknologi; melalui pengabdian kepada masyarakat, hasil keilmuan tersebut diarahkan untuk memberi manfaat nyata bagi masyarakat, khususnya di Sulawesi Selatan.</p>
<p>Berita terkini mengenai kegiatan penelitian dan pengabdian dapat pula diikuti melalui kategori Penelitian dan Pengabdian kepada Masyarakat pada halaman berita.</p>
HTML],
            'keunggulan' => ['Keunggulan Kampus', 'Mengapa belajar di Universitas Cokroaminoto Makassar', <<<'HTML'
<p><strong>Lingkungan Akademik yang Kondusif</strong> — Kegiatan belajar mengajar didukung oleh dosen dan sivitas akademika dalam suasana kampus yang mendorong pengembangan ilmu pengetahuan dan karakter mahasiswa.</p>
<p><strong>Pendidikan, Penelitian, dan Pengabdian</strong> — Universitas menjalankan Tri Dharma perguruan tinggi secara terpadu agar ilmu yang dipelajari memberi manfaat nyata bagi masyarakat.</p>
<p><strong>Nilai Keislaman dalam Kehidupan Kampus</strong> — Kegiatan kampus diarahkan untuk menumbuhkan integritas, etos belajar, dan kepedulian sosial sivitas akademika.</p>
<p><strong>Semangat Kewirausahaan</strong> — Mahasiswa didorong mengembangkan kreativitas dan kemandirian melalui pembelajaran dan kegiatan kampus.</p>
<p><strong>Layanan Informasi Terpadu melalui SIAKA</strong> — Informasi akademik dan profil kampus dapat diakses melalui portal ini, didukung sistem informasi akademik yang dikelola kampus.</p>
<p><strong>Keterbukaan Informasi</strong> — Profil, struktur organisasi, berita, dan kontak resmi kampus disajikan secara terbuka melalui portal ini.</p>
HTML],
            'kehidupan-kampus' => ['Kehidupan Kampus', 'Kegiatan akademik dan kemahasiswaan di lingkungan kampus', <<<'HTML'
<p>Kehidupan kampus Universitas Cokroaminoto Makassar diwarnai kegiatan perkuliahan, diskusi keilmuan, serta aktivitas kemahasiswaan yang menjadi bagian dari proses pembelajaran.</p>
<p>Organisasi mahasiswa dan berbagai kegiatan sivitas akademika tumbuh dalam lingkungan kampus yang mendukung pengembangan kepemimpinan, kreativitas, dan kepedulian sosial mahasiswa. Dokumentasi kegiatan dapat dilihat melalui galeri dan halaman berita kampus.</p>
HTML],
            'faq' => ['Pertanyaan yang Sering Diajukan', 'Jawaban atas pertanyaan yang paling sering disampaikan kepada kampus', <<<'HTML'
<h3>Bagaimana cara memperoleh informasi program studi?</h3>
<p>Calon mahasiswa dapat melihat daftar fakultas dan program studi pada halaman Fakultas &amp; Program Studi di portal ini, lalu menghubungi kampus melalui halaman Kontak untuk informasi lebih lanjut.</p>
<h3>Bagaimana cara menghubungi universitas?</h3>
<p>Silakan gunakan informasi kontak resmi yang tersedia pada halaman Kontak, atau kunjungi kampus pada jam layanan yang tercantum di halaman tersebut.</p>
<h3>Di mana saya dapat melihat struktur organisasi universitas?</h3>
<p>Struktur organisasi beserta periode berlakunya ditampilkan pada halaman Struktur Organisasi.</p>
<h3>Bagaimana cara mengakses layanan SIAKA?</h3>
<p>Pengguna dengan akun kampus dapat masuk melalui tombol Masuk SIAKA di portal ini. Akun mahasiswa, dosen, dan tenaga kependidikan diterbitkan dan dikelola oleh pihak kampus.</p>
<h3>Kapan penerimaan mahasiswa baru dibuka?</h3>
<p>Jadwal dan tata cara penerimaan mahasiswa baru akan diumumkan melalui kanal resmi universitas. Calon pendaftar dapat menghubungi kampus melalui halaman Kontak untuk memperoleh informasi terkini.</p>
HTML],
        ];

        foreach ($pages as $key => [$title, $subtitle, $content]) {
            LandingPage::updateOrCreate(
                ['page_key' => $key],
                [
                    'title' => $title,
                    'subtitle' => $subtitle,
                    'content' => $content,
                    'status' => 'published',
                    'published_at' => now(),
                ]
            );
        }

        foreach ([
            ['Fakultas & Program Studi', 'Pilihan pendidikan tinggi di Makassar', 'Jelajahi fakultas dan program studi Universitas Cokroaminoto Makassar, lalu hubungi kampus untuk informasi lebih lanjut.', 'Jelajahi Program Studi', '/fakultas', 2],
            ['Ruang Belajar & Perpustakaan', 'Suasana belajar sivitas akademika', 'Dokumentasi suasana belajar dan literasi mahasiswa dapat dilihat melalui galeri dan berita pada portal ini.', 'Lihat Galeri', '/galeri', 3],
            ['Penelitian & Pengabdian kepada Masyarakat', 'Tri Dharma perguruan tinggi', 'Kegiatan penelitian dan pengabdian yang terdokumentasi akan ditampilkan melalui berita resmi kampus.', 'Berita Kampus', '/berita', 4],
        ] as [$title, $subtitle, $description, $buttonLabel, $buttonUrl, $order]) {
            HeroSlide::firstOrCreate(
                ['title' => $title],
                [
                    'subtitle' => $subtitle,
                    'description' => $description,
                    'button_label' => $buttonLabel,
                    'button_url' => $buttonUrl,
                    'sort_order' => $order,
                    'is_visible' => true,
                    'status' => 'published',
                ]
            );
        }

        $categoryIds = [];
        foreach (['Berita Universitas', 'Kegiatan Akademik', 'Kemahasiswaan', 'Penelitian', 'Pengabdian kepada Masyarakat', 'Prestasi', 'Pengumuman'] as $name) {
            $categoryIds[$name] = NewsCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            )->id;
        }

        $articles = [
            ['selamat-datang-di-portal-siaka-ucm', 'Selamat Datang di Portal SIAKA Universitas Cokroaminoto Makassar', 'Pengumuman', 'Portal informasi resmi kampus kini dapat diakses oleh sivitas akademika dan masyarakat.', $bridge, 6],
            ['mengenal-layanan-informasi-akademik-ucm', 'Mengenal Layanan Informasi Akademik UCM', 'Berita Universitas', 'Simak berbagai layanan informasi akademik yang tersedia melalui portal SIAKA.', $lecture, 5],
            ['suasana-belajar-dan-literasi-di-kampus', 'Suasana Belajar dan Literasi di Lingkungan Kampus', 'Kegiatan Akademik', 'Ruang belajar dan perpustakaan menjadi bagian penting dari aktivitas akademik mahasiswa.', $library, 4],
            ['galeri-kegiatan-kampus-kini-daring', 'Galeri Kegiatan Kampus Kini Dapat Dilihat Secara Daring', 'Kemahasiswaan', 'Dokumentasi kegiatan kampus dapat disaksikan melalui halaman galeri portal ini.', $bridge, 3],
            ['penelitian-dan-pengabdian-kontribusi-kampus', 'Penelitian dan Pengabdian: Kontribusi Kampus bagi Masyarakat', 'Penelitian', 'Universitas menjalankan Tri Dharma melalui penelitian dan pengabdian kepada masyarakat.', $books, 2],
            ['informasi-kampus-melalui-portal-resmi', 'Informasi Kampus Tersedia Melalui Portal Resmi', 'Prestasi', 'Berita dan publikasi kampus akan diumumkan secara berkala melalui portal ini.', $library, 1],
        ];

        foreach ($articles as [$slug, $title, $category, $excerpt, $thumb, $daysAgo]) {
            NewsArticle::updateOrCreate(
                ['slug' => $slug],
                [
                    'news_category_id' => $categoryIds[$category],
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'content' => "<p>{$excerpt}</p><p>Informasi selengkapnya dapat diperoleh melalui halaman kontak kampus atau dengan mengunjungi portal ini secara berkala. Universitas Cokroaminoto Makassar menyajikan informasi resmi mengenai profil, akademik, dan kegiatan kampus melalui portal ini.</p>",
                    'thumbnail_path' => $thumb,
                    'author_name' => 'Admin Portal (Demo)',
                    'status' => 'published',
                    'published_at' => now()->subDays($daysAgo),
                ]
            );
        }

        $galleryCategories = [];
        foreach (['Akademik', 'Kampus', 'Fasilitas'] as $name) {
            $galleryCategories[$name] = GalleryCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            )->id;
        }

        $galleryItems = [
            ['Mahasiswa Beraktivitas di Area Kampus (Ilustrasi)', $bridge, 'Kampus', 'Ilustrasi suasana mahasiswa beraktivitas di lingkungan kampus. Foto CC0 oleh Fons Heijnsbroek.'],
            ['Suasana Ruang Kuliah (Ilustrasi)', $lecture, 'Akademik', 'Ilustrasi ruang kuliah yang digunakan untuk perkuliahan. Foto CC0 oleh Garden Sprite.'],
            ['Ruang Baca Perpustakaan (Ilustrasi)', $library, 'Fasilitas', 'Ilustrasi suasana ruang baca perpustakaan. Foto CC0 via Rawpixel.'],
            ['Literasi dan Pembelajaran (Ilustrasi)', $books, 'Akademik', 'Ilustrasi buku terbuka sebagai simbol literasi dan pembelajaran. Foto CC0 oleh Matt Bango.'],
            ['Kegiatan Kemahasiswaan (Ilustrasi)', $bridge, 'Kampus', 'Ilustrasi aktivitas mahasiswa di lingkungan kampus. Foto CC0 oleh Fons Heijnsbroek.'],
            ['Fasilitas Belajar Kampus (Ilustrasi)', $lecture, 'Fasilitas', 'Ilustrasi fasilitas ruang belajar kampus. Foto CC0 oleh Garden Sprite.'],
        ];

        foreach ($galleryItems as $index => [$title, $image, $category, $description]) {
            GalleryItem::firstOrCreate(
                ['title' => $title],
                [
                    'gallery_category_id' => $galleryCategories[$category],
                    'image_path' => $image,
                    'description' => $description,
                    'sort_order' => $index + 1,
                    'is_visible' => true,
                    'status' => 'published',
                ]
            );
        }

        $facilities = [
            ['Perpustakaan', $library, 'Ruang baca dan layanan perpustakaan yang mendukung kegiatan belajar, membaca, dan riset mahasiswa.'],
            ['Ruang Kuliah', $lecture, 'Ruang-ruang perkuliahan yang digunakan untuk kegiatan pembelajaran tatap muka.'],
            ['Area Kampus', $bridge, 'Area lingkungan kampus tempat beraktivitasnya sivitas akademika setiap hari.'],
            ['Sumber Belajar', $books, 'Koleksi buku dan bahan literasi yang mendukung pembelajaran dan penelitian.'],
        ];

        foreach ($facilities as $index => [$name, $image, $description]) {
            CampusFacility::firstOrCreate(
                ['name' => $name],
                [
                    'description' => $description,
                    'image_path' => $image,
                    'location' => 'Lingkungan Kampus (Demo)',
                    'sort_order' => $index + 1,
                    'is_visible' => true,
                    'status' => 'published',
                ]
            );
        }

        LandingStat::firstOrCreate(
            ['label' => 'Alumni'],
            ['source_type' => 'manual', 'manual_value' => '3.159', 'suffix' => '', 'sort_order' => 5, 'is_visible' => true, 'status' => 'published']
        );
        LandingStat::firstOrCreate(
            ['label' => 'Akreditasi Institusi'],
            ['source_type' => 'manual', 'manual_value' => 'Baik Sekali', 'suffix' => '', 'sort_order' => 6, 'is_visible' => true, 'status' => 'published']
        );

        $this->seedOrganizationDemo();
    }

    protected function seedOrganizationDemo(): void
    {
        $period = OrganizationPeriod::firstOrCreate(
            ['name' => 'Periode 2025–2029'],
            [
                'start_date' => '2025-01-01',
                'end_date' => '2029-12-31',
                'status' => 'published',
                'is_active' => true,
                'published_at' => now(),
            ]
        );

        $makePosition = function (string $name, ?int $parentId, int $level, int $sort) use ($period) {
            return OrganizationPosition::firstOrCreate(
                ['organization_period_id' => $period->id, 'position_name' => $name],
                ['parent_id' => $parentId, 'level' => $level, 'sort_order' => $sort, 'is_visible' => true, 'status' => 'published']
            );
        };

        $makePerson = function (string $fullName, ?string $prefix = null, ?string $suffix = null) {
            return OrganizationPerson::firstOrCreate(
                ['full_name' => $fullName],
                ['title_prefix' => $prefix, 'title_suffix' => $suffix, 'is_active' => true]
            );
        };

        $appoint = function ($position, $person) {
            OrganizationAppointment::firstOrCreate(
                ['organization_position_id' => $position->id, 'organization_person_id' => $person->id],
                ['start_date' => '2025-01-01', 'end_date' => '2029-12-31', 'status' => 'published']
            );
        };

        $rektor = $makePosition('Rektor', null, 0, 1);
        $appoint($rektor, $makePerson('Lukman Daris', 'Dr.', 'S.Pi., M.Si.'));

        $wrAkademik = $makePosition('Wakil Rektor Bidang Akademik', $rektor->id, 1, 1);
        $appoint($wrAkademik, $makePerson('Andi Wijaya (Dummy)'));
        $wrUmum = $makePosition('Wakil Rektor Bidang Umum dan Keuangan', $rektor->id, 1, 2);
        $appoint($wrUmum, $makePerson('Sitti Aminah (Dummy)'));
        $wrKemahasiswaan = $makePosition('Wakil Rektor Bidang Kemahasiswaan', $rektor->id, 1, 3);
        $appoint($wrKemahasiswaan, $makePerson('Rahman Hakim (Dummy)'));
        $sekretaris = $makePosition('Sekretaris Universitas', $rektor->id, 1, 4);
        $appoint($sekretaris, $makePerson('Nur Fadillah (Dummy)'));

        $deans = [
            'Dekan Fakultas Teknik' => 'Prof. Dummy Teknik',
            'Dekan Fakultas Sains' => 'Prof. Dummy Sains',
            'Dekan Fakultas Ekonomi' => 'Prof. Dr. Dewi Anggraini (Dummy)',
            'Dekan Fakultas Hukum' => 'Dr. Bambang Sutrisno (Dummy)',
            'Dekan Fakultas Keguruan dan Ilmu Pendidikan' => 'Prof. Dr. Sitti Rahmawati (Dummy)',
        ];

        $sort = 1;
        foreach ($deans as $positionName => $personName) {
            $appoint($makePosition($positionName, $wrAkademik->id, 2, $sort), $makePerson($personName));
            $sort++;
        }

        $appoint($makePosition('Kepala Biro Umum', $wrUmum->id, 2, 1), $makePerson('Bambang Riyanto (Dummy)'));
        $appoint($makePosition('Kepala Biro Keuangan', $wrUmum->id, 2, 2), $makePerson('Ratna Sari (Dummy)'));
        $appoint($makePosition('Kepala Biro Kemahasiswaan', $wrKemahasiswaan->id, 2, 1), $makePerson('Yusuf Hamzah (Dummy)'));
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
