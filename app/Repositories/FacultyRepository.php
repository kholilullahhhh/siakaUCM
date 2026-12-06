<?php

namespace App\Repositories;

use App\Contracts\Repositories\FacultyRepository as FacultyRepositoryContract;
use App\Models\Faculty;
use App\Support\AcademicScope;

class FacultyRepository extends BaseRepository implements FacultyRepositoryContract
{
    public function __construct(Faculty $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->withCount('studyPrograms')
            ->orderBy('name')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->withCount('studyPrograms')
            ->orderBy('name');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->facultyId !== null) {
            return $query->whereKey($scope->facultyId)->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query
                ->whereHas('studyPrograms', fn ($program) => $program->whereKey($scope->studyProgramId))
                ->get();
        }

        return collect();
    }
}
