<?php

namespace App\Repositories;

use App\Contracts\Repositories\OrganizationPersonRepository as OrganizationPersonRepositoryContract;
use App\Models\OrganizationPerson;

class OrganizationPersonRepository extends BaseRepository implements OrganizationPersonRepositoryContract
{
    public function __construct(OrganizationPerson $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->orderBy('full_name')->get();
    }
}
