<?php

namespace App\Repositories;

use App\Contracts\Repositories\CurriculumCourseRepository as CurriculumCourseRepositoryContract;
use App\Models\CurriculumCourse;
use App\Support\AcademicScope;

class CurriculumCourseRepository extends BaseRepository implements CurriculumCourseRepositoryContract
{
    public function __construct(CurriculumCourse $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['curriculum.studyProgram', 'course'])
            ->orderBy('curriculum_id')
            ->orderBy('semester_no')
            ->orderBy('id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['curriculum.studyProgram', 'course'])
            ->orderBy('curriculum_id')
            ->orderBy('semester_no')
            ->orderBy('id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query
                ->whereHas('curriculum', fn ($curriculum) => $curriculum->where('study_program_id', $scope->studyProgramId))
                ->get();
        }

        if ($scope->facultyId !== null) {
            return $query
                ->whereHas('curriculum.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))
                ->get();
        }

        return collect();
    }
}
