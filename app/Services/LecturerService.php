<?php

namespace App\Services;

use App\Repositories\LecturerRepository;
use App\Support\AcademicScope;
use Illuminate\Validation\ValidationException;

class LecturerService extends BaseService
{
    public function __construct(LecturerRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        return $this->repository->allForScope($scope, $filters);
    }

    public function delete(int $id)
    {
        $lecturer = $this->repository->find($id);

        if ($lecturer->academicAdvisors()->exists()) {
            throw ValidationException::withMessages([
                'lecturer' => 'Dosen tidak dapat dihapus karena masih memiliki penugasan sebagai dosen wali.',
            ]);
        }

        return parent::delete($id);
    }
}
