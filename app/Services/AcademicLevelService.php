<?php

namespace App\Services;

use App\Repositories\AcademicLevelRepository;
use Illuminate\Validation\ValidationException;

class AcademicLevelService extends BaseService
{
    public function __construct(AcademicLevelRepository $repository)
    {
        parent::__construct($repository);
    }

    public function delete(int $id)
    {
        $level = $this->repository->find($id);

        if ($level->studyPrograms()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'academic_level' => 'Jenjang tidak dapat dihapus karena masih digunakan oleh program studi.',
            ]);
        }

        return parent::delete($id);
    }
}
