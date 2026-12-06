<?php

namespace App\Repositories;

use App\Contracts\Repositories\CurriculumRepository as CurriculumRepositoryContract;
use App\Models\Curriculum;
use App\Support\AcademicScope;

class CurriculumRepository extends BaseRepository implements CurriculumRepositoryContract
{
    public function __construct(Curriculum $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['studyProgram', 'academicYear'])
            ->orderBy('name')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['studyProgram', 'academicYear'])
            ->orderBy('name');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query->where('study_program_id', $scope->studyProgramId)->get();
        }

        if ($scope->facultyId !== null) {
            return $query
                ->whereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))
                ->get();
        }

        return collect();
    }

    public function deactivateForProgram(int $studyProgramId, ?int $exceptId = null): void
    {
        $query = $this->model->newQuery()->where('study_program_id', $studyProgramId);

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        $query->update(['is_active' => false]);
    }
}
