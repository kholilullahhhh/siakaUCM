<?php

namespace App\Services;

use App\Repositories\AcademicYearRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicYearService extends BaseService
{
    public function __construct(AcademicYearRepository $repository)
    {
        parent::__construct($repository);
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            if (! empty($data['is_active'])) {
                $this->repository->deactivateAll();
            }

            return $this->repository->create($data);
        });
    }

    public function update(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            if (! empty($data['is_active'])) {
                $this->repository->deactivateAll($id);
            }

            return $this->repository->update($id, $data);
        });
    }

    public function delete(int $id)
    {
        $academicYear = $this->repository->find($id);

        if ($academicYear->semesters()->exists()) {
            throw ValidationException::withMessages([
                'academic_year' => 'Tahun akademik tidak dapat dihapus karena masih memiliki semester.',
            ]);
        }

        return parent::delete($id);
    }
}
