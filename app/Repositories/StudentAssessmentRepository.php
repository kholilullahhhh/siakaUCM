<?php

namespace App\Repositories;

use App\Contracts\Repositories\StudentAssessmentRepository as StudentAssessmentRepositoryContract;
use App\Models\StudentAssessment;
use App\Support\AcademicScope;

class StudentAssessmentRepository extends BaseRepository implements StudentAssessmentRepositoryContract
{
    public function __construct(StudentAssessment $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['assessmentComponent.classOffering.course', 'student'])
            ->orderByDesc('assessment_component_id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['assessmentComponent.classOffering.course', 'student'])
            ->orderByDesc('assessment_component_id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studentId !== null) {
            return $query->where('student_id', $scope->studentId)->get();
        }

        if ($scope->lecturerId !== null) {
            return $query
                ->whereHas('assessmentComponent.classOffering.teachingAssignments', function ($assignment) use ($scope) {
                    $assignment->where('lecturer_id', $scope->lecturerId)->where('is_active', true);
                })
                ->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query
                ->whereHas('assessmentComponent.classOffering', fn ($offering) => $offering->where('study_program_id', $scope->studyProgramId))
                ->get();
        }

        if ($scope->facultyId !== null) {
            return $query
                ->whereHas('assessmentComponent.classOffering.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))
                ->get();
        }

        return collect();
    }
}
