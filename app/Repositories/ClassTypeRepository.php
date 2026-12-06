<?php

namespace App\Repositories;

use App\Contracts\Repositories\ClassTypeRepository as ClassTypeRepositoryContract;
use App\Models\ClassType;

class ClassTypeRepository extends BaseRepository implements ClassTypeRepositoryContract
{
    public function __construct(ClassType $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->orderBy('name')->get();
    }
}
