<?php

namespace App\Services;

use App\Repositories\CurriculumRepository;
use App\Support\AcademicScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CurriculumService extends BaseService
{
    public function __construct(CurriculumRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            if (! empty($data['is_active'])) {
                $this->repository->deactivateForProgram($data['study_program_id']);
            }

            return $this->repository->create($data);
        });
    }

    public function update(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            if (! empty($data['is_active'])) {
                $this->repository->deactivateForProgram($data['study_program_id'], $id);
            }

            return $this->repository->update($id, $data);
        });
    }

    public function delete(int $id)
    {
        $curriculum = $this->repository->find($id);

        if ($curriculum->students()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'curriculum' => 'Kurikulum tidak dapat dihapus karena masih digunakan oleh mahasiswa.',
            ]);
        }

        if ($curriculum->curriculumCourses()->exists()) {
            throw ValidationException::withMessages([
                'curriculum' => 'Kurikulum tidak dapat dihapus karena masih memiliki mata kuliah.',
            ]);
        }

        return parent::delete($id);
    }
}
