<?php

namespace App\Repositories;

use App\Contracts\Repositories\TeachingAssignmentRepository as TeachingAssignmentRepositoryContract;
use App\Models\TeachingAssignment;
use App\Support\AcademicScope;

class TeachingAssignmentRepository extends BaseRepository implements TeachingAssignmentRepositoryContract
{
    public function __construct(TeachingAssignment $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['classOffering.course', 'classOffering.semester', 'lecturer'])
            ->orderByDesc('class_offering_id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['classOffering.course', 'classOffering.semester', 'lecturer'])
            ->orderByDesc('class_offering_id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->lecturerId !== null) {
            return $query->where('lecturer_id', $scope->lecturerId)->get();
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

    public function deactivateOtherMainAssignments(int $classOfferingId, ?int $exceptId = null): void
    {
        $query = $this->model->newQuery()
            ->where('class_offering_id', $classOfferingId)
            ->where('role', 'utama');

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        $query->update(['is_active' => false]);
    }
}
