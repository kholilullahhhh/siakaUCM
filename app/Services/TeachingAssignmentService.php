<?php

namespace App\Services;

use App\Repositories\TeachingAssignmentRepository;
use App\Support\AcademicScope;
use Illuminate\Support\Facades\DB;

class TeachingAssignmentService extends BaseService
{
    public function __construct(TeachingAssignmentRepository $repository)
    {
        parent::__construct($repository);
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->repository->allForScope($scope);
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            if (($data['role'] ?? null) === 'utama' && ! empty($data['is_active'])) {
                $this->repository->deactivateOtherMainAssignments((int) $data['class_offering_id']);
            }

            return parent::create($data);
        });
    }

    public function update(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            if (($data['role'] ?? null) === 'utama' && ! empty($data['is_active'])) {
                $this->repository->deactivateOtherMainAssignments((int) $data['class_offering_id'], $id);
            }

            return parent::update($id, $data);
        });
    }
}
