<?php

namespace App\Services;

use App\Models\Student;
use App\Repositories\TranscriptSnapshotRepository;
use App\Support\AcademicScope;

class TranscriptSnapshotService extends BaseService
{
    public function __construct(
        TranscriptSnapshotRepository $repository,
        protected AcademicResultService $academicResultService
    ) {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function createSnapshot(Student $student, ?int $actorId = null)
    {
        return $this->academicResultService->createSnapshot($student, $actorId);
    }
}
