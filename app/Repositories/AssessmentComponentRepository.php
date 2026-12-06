<?php

namespace App\Repositories;

use App\Contracts\Repositories\AssessmentComponentRepository as AssessmentComponentRepositoryContract;
use App\Models\AssessmentComponent;
use App\Support\AcademicScope;

class AssessmentComponentRepository extends BaseRepository implements AssessmentComponentRepositoryContract
{
    public function __construct(AssessmentComponent $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['classOffering.course', 'classOffering.semester'])
            ->orderBy('class_offering_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['classOffering.course', 'classOffering.semester'])
            ->orderBy('class_offering_id')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->lecturerId !== null) {
            return $query
                ->whereHas('classOffering.teachingAssignments', function ($assignment) use ($scope) {
                    $assignment->where('lecturer_id', $scope->lecturerId)->where('is_active', true);
                })
                ->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query
                ->whereHas('classOffering', fn ($offering) => $offering->where('study_program_id', $scope->studyProgramId))
                ->get();
        }

        if ($scope->facultyId !== null) {
            return $query
                ->whereHas('classOffering.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))
                ->get();
        }

        return collect();
    }

    public function activeWeightTotal(int $classOfferingId, ?int $exceptId = null): float
    {
        $query = $this->model->newQuery()
            ->where('class_offering_id', $classOfferingId)
            ->where('is_active', true);

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        return (float) $query->sum('weight');
    }
}
