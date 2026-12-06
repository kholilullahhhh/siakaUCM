<?php

namespace App\Repositories;

use App\Contracts\Repositories\AcademicLevelRepository as AcademicLevelRepositoryContract;
use App\Models\AcademicLevel;

class AcademicLevelRepository extends BaseRepository implements AcademicLevelRepositoryContract
{
    public function __construct(AcademicLevel $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->orderBy('name')->get();
    }
}
