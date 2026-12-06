<?php

namespace App\Repositories;

use App\Contracts\Repositories\StudyPlanHistoryRepository as StudyPlanHistoryRepositoryContract;
use App\Models\StudyPlanHistory;
use App\Support\AcademicScope;

class StudyPlanHistoryRepository extends BaseRepository implements StudyPlanHistoryRepositoryContract
{
    public function __construct(StudyPlanHistory $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['studyPlanCard.student', 'actedBy'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['studyPlanCard.student', 'actedBy'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studentId !== null) {
            return $query->whereHas('studyPlanCard', fn ($card) => $card->where('student_id', $scope->studentId))->get();
        }

        if ($scope->lecturerId !== null) {
            return $query->whereHas('studyPlanCard', fn ($card) => $card->where('academic_advisor_id', $scope->lecturerId))->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query
                ->whereHas('studyPlanCard.student', fn ($student) => $student->where('study_program_id', $scope->studyProgramId))
                ->get();
        }

        if ($scope->facultyId !== null) {
            return $query
                ->whereHas('studyPlanCard.student.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))
                ->get();
        }

        return collect();
    }
}
