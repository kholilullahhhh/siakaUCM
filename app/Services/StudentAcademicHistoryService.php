<?php

namespace App\Services;

use App\Repositories\StudentAcademicHistoryRepository;
use App\Support\AcademicScope;

class StudentAcademicHistoryService extends BaseService
{
    public function __construct(StudentAcademicHistoryRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function create(array $data)
    {
        $data['created_by'] = auth()->id();

        return parent::create($data);
    }
}
