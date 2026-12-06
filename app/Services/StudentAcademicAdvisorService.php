<?php

namespace App\Services;

use App\Repositories\StudentAcademicAdvisorRepository;
use App\Support\AcademicScope;
use Illuminate\Validation\ValidationException;

class StudentAcademicAdvisorService extends BaseService
{
    public function __construct(StudentAcademicAdvisorRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function create(array $data)
    {
        $this->ensureUniqueAssignment($data);

        $data['assigned_by'] = auth()->id();

        return parent::create($data);
    }

    public function update(int $id, array $data)
    {
        $this->ensureUniqueAssignment($data, $id);

        return parent::update($id, $data);
    }

    protected function ensureUniqueAssignment(array $data, ?int $ignoreId = null): void
    {
        if ($this->repository->existsForStudentYear(
            (int) $data['student_id'],
            (int) $data['academic_year_id'],
            $ignoreId
        )) {
            throw ValidationException::withMessages([
                'student_id' => 'Mahasiswa sudah memiliki dosen wali pada tahun akademik tersebut.',
            ]);
        }
    }
}
