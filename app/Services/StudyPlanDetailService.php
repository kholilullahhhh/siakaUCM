<?php

namespace App\Services;

use App\Repositories\StudyPlanDetailRepository;
use App\Support\AcademicScope;

class StudyPlanDetailService extends BaseService
{
    public function __construct(StudyPlanDetailRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }
}
