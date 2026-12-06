<?php

namespace App\Repositories;

use App\Contracts\Repositories\BillingTypeRepository as BillingTypeRepositoryContract;
use App\Models\BillingType;
use App\Support\AcademicScope;

class BillingTypeRepository extends BaseRepository implements BillingTypeRepositoryContract
{
    public function __construct(BillingType $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->orderBy('name')->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        return $this->all();
    }
}
