<?php

namespace App\Services;

use App\Models\ClassOffering;
use App\Models\ClassParticipant;
use App\Models\CourseGrade;
use App\Models\GradeScale;
use App\Models\Student;
use App\Models\StudentAssessment;
use App\Repositories\CourseGradeRepository;
use App\Support\AcademicScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CourseGradeService extends BaseService
{
    public function __construct(CourseGradeRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        return $this->repository->allForScope($scope, $filters);
    }

    public function assertWeightsComplete(ClassOffering $offering): void
    {
        $components = $offering->assessmentComponents->where('is_active', true);
        $total = round((float) $components->sum('weight'), 2);

        if ($components->isEmpty() || $total !== 100.00) {
            throw ValidationException::withMessages([
                'weight' => 'Total bobot komponen aktif harus tepat 100% sebelum nilai diinput atau difinalisasi.',
            ]);
        }
    }

    public function recalculateDraft(ClassOffering $offering, Student $student): ?CourseGrade
    {
        $existing = CourseGrade::query()
            ->where('class_offering_id', $offering->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing && in_array($existing->status, ['finalized', 'published'], true)) {
            return $existing;
        }

        $offering->loadMissing(['course', 'assessmentComponents']);
        $components = $offering->assessmentComponents->where('is_active', true)->values();
        $scores = StudentAssessment::query()
            ->where('student_id', $student->id)
            ->whereIn('assessment_component_id', $components->pluck('id')->all())
            ->pluck('score', 'assessment_component_id');

        $finalScore = null;
        $scale = null;
        $totalWeight = round((float) $components->sum('weight'), 2);

        if ($components->isNotEmpty()
            && $totalWeight === 100.00
            && $scores->count() === $components->count()
            && $scores->every(fn ($score) => $score !== null)) {
            $computed = 0.0;

            foreach ($components as $component) {
                $computed += ((float) $scores[$component->id] / (float) $component->max_score) * (float) $component->weight;
            }

            $finalScore = round($computed, 2);
            $scale = GradeScale::findForScore($finalScore);

            if (! $scale) {
                throw ValidationException::withMessages([
                    'score' => 'Nilai akhir mahasiswa berada di luar rentang skala nilai aktif.',
                ]);
            }
        }

        $grade = CourseGrade::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'class_offering_id' => $offering->id,
            ],
            [
                'semester_id' => $offering->semester_id,
                'course_id' => $offering->course_id,
                'course_code_snapshot' => $offering->course->code,
                'course_name_snapshot' => $offering->course->name,
                'sks_snapshot' => (int) $offering->course->sks,
                'final_score' => $finalScore,
                'letter_grade' => $scale?->letter,
                'grade_point' => $scale?->grade_point,
                'status' => 'draft',
            ]
        );

        return $grade;
    }

    public function finalizeOffering(int $classOfferingId, ?int $actorId = null): int
    {
        return DB::transaction(function () use ($classOfferingId, $actorId) {
            $offering = ClassOffering::with(['course', 'assessmentComponents'])
                ->lockForUpdate()
                ->findOrFail($classOfferingId);

            $this->assertWeightsComplete($offering);

            $participants = ClassParticipant::query()
                ->where('class_offering_id', $offering->id)
                ->where('status', 'active')
                ->with('student')
                ->get();

            if ($participants->isEmpty()) {
                throw ValidationException::withMessages([
                    'class_offering_id' => 'Kelas belum memiliki peserta aktif.',
                ]);
            }

            $componentIds = $offering->assessmentComponents->where('is_active', true)->pluck('id')->all();
            $incomplete = [];

            foreach ($participants as $participant) {
                $grade = $this->recalculateDraft($offering, $participant->student);

                if ($grade && $grade->status === 'published') {
                    throw ValidationException::withMessages([
                        'class_offering_id' => 'Nilai untuk '.$participant->student->name.' sudah dipublikasi dan tidak dapat difinalisasi ulang.',
                    ]);
                }

                $scoreCount = StudentAssessment::query()
                    ->where('student_id', $participant->student_id)
                    ->whereIn('assessment_component_id', $componentIds)
                    ->whereNotNull('score')
                    ->count();

                if ($scoreCount !== count($componentIds) || ! $grade || $grade->final_score === null) {
                    $incomplete[] = $participant->student->name;
                }
            }

            if ($incomplete !== []) {
                throw ValidationException::withMessages([
                    'scores' => 'Nilai belum lengkap untuk: '.implode(', ', $incomplete).'.',
                ]);
            }

            $finalized = 0;

            foreach ($participants as $participant) {
                $grade = CourseGrade::query()
                    ->where('class_offering_id', $offering->id)
                    ->where('student_id', $participant->student_id)
                    ->firstOrFail();

                if ($grade->status === 'finalized') {
                    continue;
                }

                $grade->update([
                    'status' => 'finalized',
                    'finalized_at' => now(),
                    'finalized_by' => $actorId,
                    'published_at' => null,
                    'published_by' => null,
                ]);

                $finalized++;
            }

            return $finalized;
        });
    }

    public function finalizeStudent(int $gradeId, ?int $actorId = null): CourseGrade
    {
        return DB::transaction(function () use ($gradeId, $actorId) {
            $grade = CourseGrade::with(['classOffering.course', 'classOffering.assessmentComponents', 'student'])
                ->lockForUpdate()
                ->findOrFail($gradeId);

            if ($grade->status === 'published') {
                throw ValidationException::withMessages([
                    'status' => 'Nilai yang sudah dipublikasi tidak dapat difinalisasi ulang.',
                ]);
            }

            $this->assertWeightsComplete($grade->classOffering);
            $recalculated = $this->recalculateDraft($grade->classOffering, $grade->student);

            if (! $recalculated || $recalculated->final_score === null) {
                throw ValidationException::withMessages([
                    'scores' => 'Nilai komponen mahasiswa belum lengkap.',
                ]);
            }

            $recalculated->update([
                'status' => 'finalized',
                'finalized_at' => now(),
                'finalized_by' => $actorId,
                'published_at' => null,
                'published_by' => null,
            ]);

            return $recalculated->fresh(['student', 'classOffering.course']);
        });
    }

    public function publishOffering(int $classOfferingId, ?int $actorId = null): int
    {
        return DB::transaction(function () use ($classOfferingId, $actorId) {
            $count = CourseGrade::query()
                ->where('class_offering_id', $classOfferingId)
                ->where('status', 'finalized')
                ->count();

            if ($count === 0) {
                throw ValidationException::withMessages([
                    'status' => 'Belum ada nilai final pada kelas ini yang dapat dipublikasi.',
                ]);
            }

            $grades = CourseGrade::query()
                ->where('class_offering_id', $classOfferingId)
                ->where('status', 'finalized')
                ->with('student')
                ->get();

            CourseGrade::query()
                ->where('class_offering_id', $classOfferingId)
                ->where('status', 'finalized')
                ->update([
                    'status' => 'published',
                    'published_at' => now(),
                    'published_by' => $actorId,
                    'updated_at' => now(),
                ]);

            foreach ($grades as $grade) {
                if ($grade->student) {
                    app(NotificationService::class)->notifyStudent(
                        $grade->student,
                        'Nilai dipublikasi',
                        'Nilai '.$grade->course_name_snapshot.' telah dipublikasi.',
                        'grade_published',
                        ['course_grade_id' => $grade->id]
                    );
                }
            }

            return $count;
        });
    }

    public function publishStudent(int $gradeId, ?int $actorId = null): CourseGrade
    {
        $grade = $this->repository->find($gradeId);

        if ($grade->status !== 'finalized') {
            throw ValidationException::withMessages([
                'status' => 'Hanya nilai final yang dapat dipublikasi.',
            ]);
        }

        $grade->update([
            'status' => 'published',
            'published_at' => now(),
            'published_by' => $actorId,
        ]);

        if ($grade->student) {
            app(NotificationService::class)->notifyStudent(
                $grade->student,
                'Nilai dipublikasi',
                'Nilai '.$grade->course_name_snapshot.' telah dipublikasi.',
                'grade_published',
                ['course_grade_id' => $grade->id]
            );
        }

        return $grade->fresh(['student', 'classOffering.course']);
    }

    public function reopen(int $gradeId, string $reason, ?int $actorId = null): CourseGrade
    {
        return DB::transaction(function () use ($gradeId, $reason, $actorId) {
            $grade = CourseGrade::lockForUpdate()->findOrFail($gradeId);

            if (! in_array($grade->status, ['finalized', 'published'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya nilai final atau terpublikasi yang dapat dibuka kembali.',
                ]);
            }

            $old = [
                'status' => $grade->status,
                'final_score' => $grade->final_score,
                'letter_grade' => $grade->letter_grade,
                'grade_point' => $grade->grade_point,
            ];

            $grade->update([
                'status' => 'draft',
                'finalized_at' => null,
                'finalized_by' => null,
                'published_at' => null,
                'published_by' => null,
            ]);

            $grade->logCustomActivity(
                'reopened',
                "Nilai dibuka kembali: {$reason}",
                [
                    'old' => $old,
                    'reason' => $reason,
                    'acted_by' => $actorId,
                ]
            );

            return $grade->fresh(['student', 'classOffering.course']);
        });
    }
}
