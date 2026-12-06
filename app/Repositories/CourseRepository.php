<?php

namespace App\Repositories;

use App\Contracts\Repositories\CourseRepository as CourseRepositoryContract;
use App\Models\Course;
use App\Support\AcademicScope;

class CourseRepository extends BaseRepository implements CourseRepositoryContract
{
    public function __construct(Course $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with('studyProgram')
            ->orderBy('code')
            ->get();
    }

    public function allForScope(AcademicScope $scope, bool $onlyActive = false)
    {
        $query = $this->model->newQuery()
            ->with('studyProgram')
            ->orderBy('code');

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query
                ->where(function ($builder) use ($scope) {
                    $builder->whereNull('study_program_id')
                        ->orWhere('study_program_id', $scope->studyProgramId);
                })
                ->get();
        }

        if ($scope->facultyId !== null) {
            return $query
                ->where(function ($builder) use ($scope) {
                    $builder->whereNull('study_program_id')
                        ->orWhereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
                })
                ->get();
        }

        return collect();
    }
}
