<?php

namespace App\Repositories;

use App\Contracts\Repositories\LecturerRepository as LecturerRepositoryContract;
use App\Models\Lecturer;
use App\Support\AcademicScope;

class LecturerRepository extends BaseRepository implements LecturerRepositoryContract
{
    public function __construct(Lecturer $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['studyProgram', 'user'])
            ->orderBy('name')
            ->get();
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        $query = $this->model->newQuery()
            ->with(['studyProgram', 'user'])
            ->orderBy('name');

        if (! $scope->all) {
            if ($scope->lecturerId !== null) {
                $query->whereKey($scope->lecturerId);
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
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('nidn', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['study_program_id'])) {
            $query->where('study_program_id', $filters['study_program_id']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        return $query->get();
    }
}
