<?php

namespace App\Repositories;

use App\Contracts\Repositories\StudyPlanDetailRepository as StudyPlanDetailRepositoryContract;
use App\Models\StudyPlanDetail;
use App\Support\AcademicScope;

class StudyPlanDetailRepository extends BaseRepository implements StudyPlanDetailRepositoryContract
{
    public function __construct(StudyPlanDetail $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['studyPlanCard.student', 'classOffering.course'])
            ->orderByDesc('study_plan_card_id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['studyPlanCard.student', 'classOffering.course'])
            ->orderByDesc('study_plan_card_id');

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
