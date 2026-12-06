<?php

namespace App\Services;

use App\Repositories\FacultyRepository;
use App\Support\AcademicScope;
use Illuminate\Validation\ValidationException;

class FacultyService extends BaseService
{
    public function __construct(FacultyRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function delete(int $id)
    {
        $faculty = $this->repository->find($id);

        if ($faculty->studyPrograms()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'faculty' => 'Fakultas tidak dapat dihapus karena masih memiliki program studi.',
            ]);
        }

        return parent::delete($id);
    }
}
