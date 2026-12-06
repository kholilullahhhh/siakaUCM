<?php

namespace App\Services;

use App\Models\ClassOffering;
use App\Models\ClassParticipant;
use App\Models\CourseGrade;
use App\Models\Student;
use App\Models\StudentAssessment;
use App\Repositories\StudentAssessmentRepository;
use App\Support\AcademicScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentAssessmentService extends BaseService
{
    public function __construct(
        StudentAssessmentRepository $repository,
        protected CourseGradeService $courseGradeService
    ) {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function saveForOffering(int $classOfferingId, array $scores, ?int $actorId = null): int
    {
        return DB::transaction(function () use ($classOfferingId, $scores, $actorId) {
            $offering = ClassOffering::with(['course', 'assessmentComponents'])
                ->lockForUpdate()
                ->findOrFail($classOfferingId);

            $this->courseGradeService->assertWeightsComplete($offering);

            $components = $offering->assessmentComponents->where('is_active', true)->keyBy('id');
            $participantIds = ClassParticipant::query()
                ->where('class_offering_id', $offering->id)
                ->where('status', 'active')
                ->pluck('student_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $affectedStudentIds = [];

            foreach ($scores as $studentId => $componentScores) {
                $studentId = (int) $studentId;

                if (! in_array($studentId, $participantIds, true)) {
                    throw ValidationException::withMessages([
                        "scores.{$studentId}" => 'Mahasiswa bukan peserta aktif kelas ini.',
                    ]);
                }

                $lockedGrade = CourseGrade::query()
                    ->where('class_offering_id', $offering->id)
                    ->where('student_id', $studentId)
                    ->whereIn('status', ['finalized', 'published'])
                    ->exists();

                if ($lockedGrade) {
                    throw ValidationException::withMessages([
                        "scores.{$studentId}" => 'Nilai mahasiswa sudah difinalisasi atau dipublikasi dan tidak dapat diubah tanpa reopen.',
                    ]);
                }

                foreach ((array) $componentScores as $componentId => $score) {
                    if ($score === null || $score === '') {
                        continue;
                    }

                    if (! isset($components[(int) $componentId])) {
                        throw ValidationException::withMessages([
                            "scores.{$studentId}.{$componentId}" => 'Komponen nilai tidak valid untuk kelas ini.',
                        ]);
                    }

                    if (! is_numeric($score) || (float) $score < 0 || (float) $score > (float) $components[(int) $componentId]->max_score) {
                        throw ValidationException::withMessages([
                            "scores.{$studentId}.{$componentId}" => 'Nilai harus antara 0 dan '.$components[(int) $componentId]->max_score.'.',
                        ]);
                    }

                    $affectedStudentIds[$studentId] = true;
                }
            }

            $saved = 0;

            foreach ($scores as $studentId => $componentScores) {
                $studentId = (int) $studentId;

                foreach ((array) $componentScores as $componentId => $score) {
                    if ($score === null || $score === '') {
                        continue;
                    }

                    StudentAssessment::query()->updateOrCreate(
                        [
                            'assessment_component_id' => (int) $componentId,
                            'student_id' => $studentId,
                        ],
                        [
                            'score' => round((float) $score, 2),
                            'graded_by' => $actorId,
                            'graded_at' => now(),
                        ]
                    );

                    $saved++;
                }
            }

            foreach (array_keys($affectedStudentIds) as $studentId) {
                $student = Student::findOrFail($studentId);
                $this->courseGradeService->recalculateDraft($offering, $student);
            }

            return $saved;
        });
    }
}
