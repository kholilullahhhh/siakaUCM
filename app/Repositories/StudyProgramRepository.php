<?php

namespace App\Repositories;

use App\Contracts\Repositories\StudyProgramRepository as StudyProgramRepositoryContract;
use App\Models\StudyProgram;
use App\Support\AcademicScope;

class StudyProgramRepository extends BaseRepository implements StudyProgramRepositoryContract
{
    public function __construct(StudyProgram $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['faculty', 'academicLevel'])
            ->orderBy('name')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['faculty', 'academicLevel'])
            ->orderBy('name');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query->whereKey($scope->studyProgramId)->get();
        }

        if ($scope->facultyId !== null) {
            return $query->where('faculty_id', $scope->facultyId)->get();
        }

        return collect();
    }
}
