<?php

namespace App\Services;

use App\Repositories\ClassParticipantRepository;
use App\Support\AcademicScope;

class ClassParticipantService extends BaseService
{
    public function __construct(ClassParticipantRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }
}
