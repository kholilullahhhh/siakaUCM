<?php

namespace App\Services;

use App\Repositories\StudyProgramRepository;
use App\Support\AcademicScope;
use Illuminate\Validation\ValidationException;

class StudyProgramService extends BaseService
{
    public function __construct(StudyProgramRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function delete(int $id)
    {
        $studyProgram = $this->repository->find($id);

        if ($studyProgram->users()->exists()) {
            throw ValidationException::withMessages([
                'study_program' => 'Program studi tidak dapat dihapus karena masih terhubung dengan pengguna.',
            ]);
        }

        return parent::delete($id);
    }
}
