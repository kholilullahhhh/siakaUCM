<?php

namespace App\Services;

use App\Models\ClassOffering;
use App\Models\ClassParticipant;
use App\Models\CourseGrade;
use App\Models\CoursePrerequisite;
use App\Models\CurriculumCourse;
use App\Models\GradeScale;
use App\Models\Semester;
use App\Models\SemesterResult;
use App\Models\Student;
use App\Models\StudentAcademicAdvisor;
use App\Models\StudentRegistration;
use App\Models\StudyPlanCard;
use App\Models\StudyPlanDetail;
use App\Models\StudyPlanHistory;
use App\Repositories\ClassOfferingRepository;
use App\Repositories\ClassParticipantRepository;
use App\Repositories\StudyPlanCardRepository;
use App\Support\AcademicScope;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudyPlanCardService extends BaseService
{
    public function __construct(
        StudyPlanCardRepository $repository,
        protected ClassOfferingRepository $offeringRepository,
        protected ClassParticipantRepository $participantRepository,
        protected FinanceEligibilityService $financeEligibilityService
    ) {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        return $this->repository->allForScope($scope, $filters);
    }

    public function create(array $data, ?int $actorId = null)
    {
        return DB::transaction(function () use ($data, $actorId) {
            $student = Student::findOrFail((int) $data['student_id']);
            $semester = Semester::findOrFail((int) $data['semester_id']);

            $data['academic_advisor_id'] = $data['academic_advisor_id'] ?? $this->advisorFor($student, $semester);
            $data['status'] = 'draft';
            $data['total_sks'] = 0;
            $data['submitted_at'] = null;
            $data['reviewed_by'] = null;
            $data['reviewed_at'] = null;
            $data['rejection_reason'] = null;

            $card = parent::create($data);
            $this->recordHistory($card, 'created', null, 'draft', null, $actorId);

            return $card->fresh(['student', 'semester']);
        });
    }

    public function addOffering(int $cardId, int $offeringId, ?int $actorId = null)
    {
        return DB::transaction(function () use ($cardId, $offeringId, $actorId) {
            $card = $this->repository->findForUpdate($cardId);
            $this->assertEditable($card);

            $offering = $this->offeringRepository->findForUpdate($offeringId);
            $this->assertCardUsable($card);
            $this->validateOffering($card, $offering, $card->details);

            $detail = StudyPlanDetail::query()
                ->where('study_plan_card_id', $card->id)
                ->where('class_offering_id', $offering->id)
                ->first();

            $fromStatus = $detail?->status;

            if ($detail) {
                if ($detail->status === 'active') {
                    throw ValidationException::withMessages([
                        'class_offering_id' => 'Kelas tersebut sudah ada pada KRS.',
                    ]);
                }

                $detail->update([
                    'sks_snapshot' => (int) $offering->course->sks,
                    'status' => 'active',
                ]);
            } else {
                $detail = StudyPlanDetail::create([
                    'study_plan_card_id' => $card->id,
                    'class_offering_id' => $offering->id,
                    'sks_snapshot' => (int) $offering->course->sks,
                    'status' => 'active',
                ]);
            }

            $this->recalculateTotal($card);
            $this->recordHistory($card, 'detail_added', $fromStatus, 'active', "Kelas {$offering->course->code} {$offering->class_code} ditambahkan.", $actorId);

            return $detail->fresh(['classOffering.course']);
        });
    }

    public function dropOffering(int $cardId, int $detailId, ?int $actorId = null)
    {
        return DB::transaction(function () use ($cardId, $detailId, $actorId) {
            $card = $this->repository->findForUpdate($cardId);
            $this->assertEditable($card);

            $detail = StudyPlanDetail::query()
                ->whereKey($detailId)
                ->where('study_plan_card_id', $card->id)
                ->firstOrFail();

            if ($detail->status !== 'active') {
                throw ValidationException::withMessages([
                    'status' => 'Mata kuliah tersebut sudah tidak aktif pada KRS.',
                ]);
            }

            $detail->update(['status' => 'dropped']);
            $this->recalculateTotal($card);
            $this->recordHistory($card, 'dropped', 'active', 'dropped', null, $actorId);

            return $detail->fresh(['classOffering.course']);
        });
    }

    public function submit(int $cardId, ?int $actorId = null)
    {
        return DB::transaction(function () use ($cardId, $actorId) {
            $card = $this->repository->findForUpdate($cardId);
            $this->assertEditable($card);
            $this->assertCardUsable($card);
            $this->validateDetails($card, $card->details);

            $from = $card->status;
            $card->update([
                'status' => 'submitted',
                'submitted_at' => now(),
                'reviewed_by' => null,
                'reviewed_at' => null,
                'rejection_reason' => null,
            ]);
            $this->recalculateTotal($card->fresh());
            $this->recordHistory($card->fresh(), 'submitted', $from, 'submitted', null, $actorId);

            return $card->fresh(['student', 'semester', 'details.classOffering.course']);
        });
    }

    public function approve(int $cardId, ?int $actorId = null)
    {
        return DB::transaction(function () use ($cardId, $actorId) {
            $card = $this->repository->findForUpdate($cardId);

            if ($card->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya KRS yang sudah diajukan yang dapat disetujui.',
                ]);
            }

            // Lock offerings in stable order before quota checks.
            $offeringIds = $card->details
                ->where('status', 'active')
                ->pluck('class_offering_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values()
                ->all();

            foreach ($offeringIds as $offeringId) {
                $this->offeringRepository->findForUpdate($offeringId);
            }

            $card = $this->repository->findForUpdate($cardId);
            $this->assertCardUsable($card);
            $this->validateDetails($card, $card->details);

            if (empty($card->academic_advisor_id)) {
                $card->academic_advisor_id = $this->advisorFor($card->student, $card->semester);
            }

            $from = $card->status;
            $card->update([
                'status' => 'approved',
                'reviewed_by' => $actorId,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->syncParticipants($card->fresh(['details.classOffering']));
            $this->recalculateTotal($card->fresh());
            $this->recordHistory($card->fresh(), 'approved', $from, 'approved', null, $actorId);
            app(NotificationService::class)->notifyStudent($card->student, 'KRS disetujui', 'KRS Anda telah disetujui.', 'study_plan_approved', ['study_plan_card_id' => $card->id]);

            return $card->fresh(['student', 'semester', 'details.classOffering.course']);
        });
    }

    public function reject(int $cardId, string $reason, ?int $actorId = null)
    {
        return $this->review($cardId, 'rejected', $reason, $actorId);
    }

    public function requestRevision(int $cardId, string $reason, ?int $actorId = null)
    {
        return $this->review($cardId, 'revised', $reason, $actorId);
    }

    public function reopenApproved(int $cardId, string $reason, ?int $actorId = null)
    {
        return DB::transaction(function () use ($cardId, $reason, $actorId) {
            $card = $this->repository->findForUpdate($cardId);

            if ($card->status !== 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya KRS approved yang dapat dibuka kembali.',
                ]);
            }

            $this->assertKrsPeriodOpen($card->semester);

            $from = $card->status;
            $this->dropParticipantsForCard($card);

            $card->update([
                'status' => 'revised',
                'reviewed_by' => $actorId,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $this->recordHistory($card->fresh(), 'revised', $from, 'revised', $reason, $actorId);
            app(NotificationService::class)->notifyStudent($card->student, 'KRS dibuka kembali', 'KRS Anda dibuka kembali untuk revisi: '.$reason, 'study_plan_revised', ['study_plan_card_id' => $card->id]);

            return $card->fresh(['student', 'semester', 'details.classOffering.course']);
        });
    }

    public function delete(int $id)
    {
        $card = $this->repository->find($id);

        if ($card->status === 'approved' || $card->status === 'submitted') {
            throw ValidationException::withMessages([
                'study_plan_card' => 'KRS yang sudah diajukan atau disetujui tidak dapat dihapus.',
            ]);
        }

        return parent::delete($id);
    }

    public function maxSks(): int
    {
        $max = (int) app(SettingService::class)->get('academic.max_sks_default', 24);

        return $max > 0 ? $max : 24;
    }

    public function maxSksForCard(StudyPlanCard $card): int
    {
        $currentSemester = $card->semester;

        if (! $currentSemester) {
            return $this->maxSks();
        }

        $previousQuery = Semester::query();

        if ($currentSemester->start_date) {
            $previousQuery->where(function ($query) use ($currentSemester) {
                $query->where('start_date', '<', $currentSemester->start_date->toDateString())
                    ->orWhere(function ($sameDate) use ($currentSemester) {
                        $sameDate->where('start_date', $currentSemester->start_date->toDateString())
                            ->where('id', '<', $currentSemester->id);
                    });
            })->orderByDesc('start_date')->orderByDesc('id');
        } else {
            $previousQuery->where('id', '<', $currentSemester->id)->orderByDesc('id');
        }

        $previousSemester = $previousQuery->first();

        if (! $previousSemester) {
            return $this->maxSks();
        }

        $previousResult = SemesterResult::query()
            ->where('student_id', $card->student_id)
            ->where('semester_id', $previousSemester->id)
            ->where('is_published', true)
            ->first();

        if (! $previousResult) {
            return $this->maxSks();
        }

        $brackets = json_decode(
            (string) get_setting('academic.max_sks_by_ips', '{"0-2.99":18,"3.0-3.49":21,"3.5-4.0":24}'),
            true
        );

        if (! is_array($brackets)) {
            return $this->maxSks();
        }

        $ips = (float) $previousResult->ips;

        foreach ($brackets as $range => $maxSks) {
            $parts = explode('-', (string) $range, 2);

            if (count($parts) !== 2) {
                continue;
            }

            if ($ips >= (float) $parts[0] && $ips <= (float) $parts[1]) {
                return max(1, (int) $maxSks);
            }
        }

        return $this->maxSks();
    }

    protected function review(int $cardId, string $toStatus, string $reason, ?int $actorId): StudyPlanCard
    {
        return DB::transaction(function () use ($cardId, $toStatus, $reason, $actorId) {
            $card = $this->repository->findForUpdate($cardId);

            if ($card->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya KRS yang sudah diajukan yang dapat ditolak atau diminta revisi.',
                ]);
            }

            $from = $card->status;
            $card->update([
                'status' => $toStatus,
                'reviewed_by' => $actorId,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $action = $toStatus === 'rejected' ? 'rejected' : 'revised';
            $this->recordHistory($card->fresh(), $action, $from, $toStatus, $reason, $actorId);
            app(NotificationService::class)->notifyStudent(
                $card->student,
                $toStatus === 'rejected' ? 'KRS ditolak' : 'KRS perlu revisi',
                ($toStatus === 'rejected' ? 'KRS Anda ditolak: ' : 'KRS Anda perlu revisi: ').$reason,
                $toStatus === 'rejected' ? 'study_plan_rejected' : 'study_plan_revised',
                ['study_plan_card_id' => $card->id]
            );

            return $card->fresh(['student', 'semester']);
        });
    }

    protected function assertEditable(StudyPlanCard $card): void
    {
        if (! in_array($card->status, StudyPlanCard::EDITABLE_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'KRS tidak sedang dapat diubah.',
            ]);
        }
    }

    protected function assertCardUsable(StudyPlanCard $card): void
    {
        $registration = StudentRegistration::query()
            ->where('student_id', $card->student_id)
            ->where('semester_id', $card->semester_id)
            ->where('status', 'approved')
            ->first();

        if (! $registration) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Registrasi semester harus disetujui terlebih dahulu sebelum mengisi KRS.',
            ]);
        }

        if ($card->student->status !== 'active') {
            throw ValidationException::withMessages([
                'class_offering_id' => 'KRS hanya dapat diisi oleh mahasiswa berstatus aktif.',
            ]);
        }

        $this->financeEligibilityService->assertNoOutstandingBills($card->student_id, $card->semester_id);
        $this->assertKrsPeriodOpen($card->semester);
    }

    protected function assertKrsPeriodOpen(Semester $semester): void
    {
        $today = Carbon::today();

        if ($semester->krs_start && $today->lt(Carbon::parse($semester->krs_start)->startOfDay())) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Periode KRS untuk semester ini belum dibuka.',
            ]);
        }

        if ($semester->krs_end && $today->gt(Carbon::parse($semester->krs_end)->endOfDay())) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Periode KRS untuk semester ini sudah ditutup.',
            ]);
        }
    }

    protected function validateDetails(StudyPlanCard $card, iterable $details): void
    {
        $active = collect($details)->where('status', 'active')->values();

        if ($active->isEmpty()) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'KRS belum memiliki mata kuliah yang dipilih.',
            ]);
        }

        $seenCourses = [];

        foreach ($active as $detail) {
            $offering = $detail->classOffering ?? ClassOffering::with(['course', 'schedules'])->findOrFail($detail->class_offering_id);
            $this->validateOffering($card, $offering, $active->except($active->search($detail))->values()->all());
            $courseId = (int) $offering->course_id;

            if (isset($seenCourses[$courseId])) {
                throw ValidationException::withMessages([
                    'class_offering_id' => 'Satu mata kuliah tidak boleh dipilih dalam dua kelas pada KRS yang sama.',
                ]);
            }

            $seenCourses[$courseId] = true;
        }

        $total = (int) $active->sum(fn ($detail) => (int) $detail->sks_snapshot);

        $maxSks = $this->maxSksForCard($card);

        if ($total > $maxSks) {
            throw ValidationException::withMessages([
                'total_sks' => 'Total SKS melebihi batas maksimal '.$maxSks.' SKS.',
            ]);
        }

        $this->assertNoScheduleConflicts($active);
    }

    protected function validateOffering(StudyPlanCard $card, ClassOffering $offering, iterable $existingDetails): void
    {
        $student = $card->student;

        if (! $offering->is_active) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Kelas yang dipilih tidak aktif.',
            ]);
        }

        if ((int) $offering->semester_id !== (int) $card->semester_id) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Kelas harus berasal dari semester KRS.',
            ]);
        }

        if ((int) $offering->study_program_id !== (int) $student->study_program_id) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Kelas harus berasal dari program studi mahasiswa.',
            ]);
        }

        $course = $offering->course;

        if (! $course || ! $course->is_active) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Mata kuliah pada kelas yang dipilih tidak aktif.',
            ]);
        }

        if ($offering->curriculum_id) {
            if ($student->curriculum_id && (int) $offering->curriculum_id !== (int) $student->curriculum_id) {
                throw ValidationException::withMessages([
                    'class_offering_id' => 'Kelas tidak berasal dari kurikulum angkatan mahasiswa.',
                ]);
            }

            $attached = CurriculumCourse::query()
                ->where('curriculum_id', $offering->curriculum_id)
                ->where('course_id', $course->id)
                ->where('is_active', true)
                ->exists();
        } elseif ($student->curriculum_id) {
            $attached = CurriculumCourse::query()
                ->where('curriculum_id', $student->curriculum_id)
                ->where('course_id', $course->id)
                ->where('is_active', true)
                ->exists();
        } else {
            $attached = CurriculumCourse::query()
                ->where('course_id', $course->id)
                ->where('is_active', true)
                ->whereHas('curriculum', fn ($curriculum) => $curriculum->where('study_program_id', $student->study_program_id))
                ->exists();
        }

        if (! $attached) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Mata kuliah belum terhubung dengan kurikulum mahasiswa.',
            ]);
        }

        foreach (collect($existingDetails)->where('status', 'active') as $detail) {
            if ((int) $detail->class_offering_id === (int) $offering->id) {
                throw ValidationException::withMessages([
                    'class_offering_id' => 'Kelas tersebut sudah ada pada KRS.',
                ]);
            }

            if ((int) ($detail->classOffering?->course_id ?? 0) === (int) $course->id) {
                throw ValidationException::withMessages([
                    'class_offering_id' => 'Satu mata kuliah tidak boleh dipilih dalam dua kelas pada KRS yang sama.',
                ]);
            }
        }

        $currentTotal = collect($existingDetails)
            ->where('status', 'active')
            ->sum(fn ($detail) => (int) $detail->sks_snapshot);

        $maxSks = $this->maxSksForCard($card);

        if ($currentTotal + (int) $course->sks > $maxSks) {
            throw ValidationException::withMessages([
                'total_sks' => 'Total SKS melebihi batas maksimal '.$maxSks.' SKS.',
            ]);
        }

        $this->assertPrerequisitesPassed($card, $course->id);
        $this->assertOfferingQuota($offering, (int) $student->id);
        $this->assertOfferingScheduleDoesNotConflict($offering, collect($existingDetails)->where('status', 'active'));

    }

    protected function assertPrerequisitesPassed(StudyPlanCard $card, int $courseId): void
    {
        $prerequisites = CoursePrerequisite::query()
            ->where('course_id', $courseId)
            ->with('prerequisite')
            ->get();

        foreach ($prerequisites as $prerequisite) {
            $grade = CourseGrade::query()
                ->where('student_id', $card->student_id)
                ->where('course_id', $prerequisite->prerequisite_course_id)
                ->where('status', 'published')
                ->orderByDesc('grade_point')
                ->first();

            $threshold = 2.00;

            if (! empty($prerequisite->minimum_grade)) {
                $scale = GradeScale::query()
                    ->where('letter', $prerequisite->minimum_grade)
                    ->first();

                if ($scale) {
                    $threshold = (float) $scale->grade_point;
                }
            }

            if (! $grade || (float) $grade->grade_point < $threshold) {
                throw ValidationException::withMessages([
                    'class_offering_id' => 'Prasyarat mata kuliah '.$prerequisite->prerequisite->code.' belum lulus dengan nilai terpublikasi.',
                ]);
            }
        }
    }

    protected function assertOfferingQuota(ClassOffering $offering, int $exceptStudentId): void
    {
        $count = $this->participantRepository->activeCountForOffering((int) $offering->id, $exceptStudentId);

        if ($count >= (int) $offering->capacity) {
            throw ValidationException::withMessages([
                'class_offering_id' => 'Kuota kelas sudah penuh.',
            ]);
        }
    }

    protected function assertOfferingScheduleDoesNotConflict(ClassOffering $offering, iterable $existingDetails): void
    {
        $newSchedules = $offering->schedules->where('is_active', true);

        foreach (collect($existingDetails) as $detail) {
            $existingOffering = $detail->classOffering;

            if (! $existingOffering) {
                continue;
            }

            foreach ($existingOffering->schedules->where('is_active', true) as $existing) {
                foreach ($newSchedules as $new) {
                    if ($this->schedulesOverlap($existing, $new)) {
                        throw ValidationException::withMessages([
                            'class_offering_id' => 'Jadwal mata kuliah bentrok dengan kelas lain pada KRS.',
                        ]);
                    }
                }
            }
        }
    }

    protected function assertNoScheduleConflicts(iterable $activeDetails): void
    {
        $details = collect($activeDetails)->values();

        for ($i = 0; $i < $details->count(); $i++) {
            for ($j = $i + 1; $j < $details->count(); $j++) {
                $a = $details[$i]->classOffering;
                $b = $details[$j]->classOffering;

                if (! $a || ! $b) {
                    continue;
                }

                foreach ($a->schedules->where('is_active', true) as $scheduleA) {
                    foreach ($b->schedules->where('is_active', true) as $scheduleB) {
                        if ($this->schedulesOverlap($scheduleA, $scheduleB)) {
                            throw ValidationException::withMessages([
                                'class_offering_id' => 'Jadwal mata kuliah bentrok antar kelas pada KRS.',
                            ]);
                        }
                    }
                }
            }
        }
    }

    protected function schedulesOverlap(object $a, object $b): bool
    {
        return (int) $a->day_of_week === (int) $b->day_of_week
            && substr((string) $a->start_time, 0, 8) < substr((string) $b->end_time, 0, 8)
            && substr((string) $a->end_time, 0, 8) > substr((string) $b->start_time, 0, 8);
    }

    protected function syncParticipants(StudyPlanCard $card): void
    {
        $activeOfferingIds = [];

        foreach ($card->details->where('status', 'active') as $detail) {
            $activeOfferingIds[] = (int) $detail->class_offering_id;

            ClassParticipant::query()->updateOrCreate(
                [
                    'class_offering_id' => $detail->class_offering_id,
                    'student_id' => $card->student_id,
                ],
                [
                    'status' => 'active',
                    'enrolled_at' => now(),
                    'dropped_at' => null,
                ]
            );
        }

        ClassParticipant::query()
            ->where('student_id', $card->student_id)
            ->where('status', 'active')
            ->whereHas('classOffering', fn ($offering) => $offering->where('semester_id', $card->semester_id))
            ->when($activeOfferingIds !== [], fn ($query) => $query->whereNotIn('class_offering_id', $activeOfferingIds))
            ->update([
                'status' => 'dropped',
                'dropped_at' => now(),
            ]);
    }

    protected function dropParticipantsForCard(StudyPlanCard $card): void
    {
        $offeringIds = $card->details->pluck('class_offering_id')->map(fn ($id) => (int) $id)->all();

        if ($offeringIds === []) {
            return;
        }

        ClassParticipant::query()
            ->where('student_id', $card->student_id)
            ->whereIn('class_offering_id', $offeringIds)
            ->where('status', 'active')
            ->update([
                'status' => 'dropped',
                'dropped_at' => now(),
            ]);
    }

    protected function recalculateTotal(StudyPlanCard $card): void
    {
        $total = (int) $card->details()->where('status', 'active')->sum('sks_snapshot');
        $card->update(['total_sks' => $total]);
    }

    protected function advisorFor(Student $student, Semester $semester): ?int
    {
        $advisor = StudentAcademicAdvisor::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $semester->academic_year_id)
            ->where('is_active', true)
            ->first();

        return $advisor?->lecturer_id;
    }

    protected function recordHistory(StudyPlanCard $card, string $action, ?string $fromStatus, ?string $toStatus, ?string $notes, ?int $actorId): void
    {
        StudyPlanHistory::create([
            'study_plan_card_id' => $card->id,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'notes' => $notes,
            'acted_by' => $actorId,
        ]);
    }
}
