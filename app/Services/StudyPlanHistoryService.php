<?php

namespace App\Services;

use App\Repositories\StudyPlanHistoryRepository;
use App\Support\AcademicScope;

class StudyPlanHistoryService extends BaseService
{
    public function __construct(StudyPlanHistoryRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }
}
