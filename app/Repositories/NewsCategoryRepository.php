<?php

namespace App\Repositories;

use App\Contracts\Repositories\NewsCategoryRepository as NewsCategoryRepositoryContract;
use App\Models\NewsCategory;

class NewsCategoryRepository extends BaseRepository implements NewsCategoryRepositoryContract
{
    public function __construct(NewsCategory $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->orderBy('name')->get();
    }
}
