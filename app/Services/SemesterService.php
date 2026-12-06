<?php

namespace App\Services;

use App\Repositories\SemesterRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SemesterService extends BaseService
{
    public function __construct(SemesterRepository $repository)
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
        $semester = $this->repository->find($id);

        if ($semester->academicCalendars()->exists()) {
            throw ValidationException::withMessages([
                'semester' => 'Semester tidak dapat dihapus karena masih memiliki agenda kalender akademik.',
            ]);
        }

        return parent::delete($id);
    }
}
