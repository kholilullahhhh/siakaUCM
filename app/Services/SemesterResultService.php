<?php

namespace App\Services;

use App\Models\Semester;
use App\Models\Student;
use App\Repositories\SemesterResultRepository;
use App\Support\AcademicScope;

class SemesterResultService extends BaseService
{
    public function __construct(
        SemesterResultRepository $repository,
        protected AcademicResultService $academicResultService
    ) {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function computeFor(Student $student, Semester $semester)
    {
        return $this->academicResultService->computeFor($student, $semester);
    }

    public function computeForSemester(Semester $semester): int
    {
        return $this->academicResultService->computeForSemester($semester);
    }

    public function publish(Student $student, Semester $semester)
    {
        return $this->academicResultService->publish($student, $semester);
    }
}
