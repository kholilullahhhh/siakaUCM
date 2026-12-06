<?php

namespace App\Repositories;

use App\Contracts\Repositories\CoursePrerequisiteRepository as CoursePrerequisiteRepositoryContract;
use App\Models\CoursePrerequisite;
use App\Support\AcademicScope;

class CoursePrerequisiteRepository extends BaseRepository implements CoursePrerequisiteRepositoryContract
{
    public function __construct(CoursePrerequisite $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['course', 'prerequisite'])
            ->orderBy('id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['course', 'prerequisite'])
            ->orderBy('id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query
                ->whereHas('course', function ($course) use ($scope) {
                    $course->whereNull('study_program_id')
                        ->orWhere('study_program_id', $scope->studyProgramId);
                })
                ->get();
        }

        if ($scope->facultyId !== null) {
            return $query
                ->whereHas('course', function ($course) use ($scope) {
                    $course->whereNull('study_program_id')
                        ->orWhereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
                })
                ->get();
        }

        return collect();
    }
}
