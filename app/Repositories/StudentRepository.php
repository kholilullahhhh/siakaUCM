<?php

namespace App\Repositories;

use App\Contracts\Repositories\StudentRepository as StudentRepositoryContract;
use App\Models\Student;
use App\Support\AcademicScope;

class StudentRepository extends BaseRepository implements StudentRepositoryContract
{
    public function __construct(Student $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['studyProgram', 'curriculum'])
            ->orderBy('name')
            ->get();
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        $query = $this->model->newQuery()
            ->with(['studyProgram', 'curriculum'])
            ->orderBy('name');

        if (! $scope->all) {
            if ($scope->studentId !== null) {
                $query->whereKey($scope->studentId);
            } elseif ($scope->lecturerId !== null) {
                $query->whereHas('advisors', fn ($advisor) => $advisor->where('lecturers.id', $scope->lecturerId));
            } elseif ($scope->studyProgramId !== null) {
                $query->where('study_program_id', $scope->studyProgramId);
            } elseif ($scope->facultyId !== null) {
                $query->whereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
            } else {
                return collect();
            }
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($builder) use ($search) {
                $builder->where('nim', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['study_program_id'])) {
            $query->where('study_program_id', $filters['study_program_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['entry_year'])) {
            $query->where('entry_year', $filters['entry_year']);
        }

        return $query->get();
    }
}
