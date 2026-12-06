<?php

namespace App\Repositories;

use App\Contracts\Repositories\BuildingRepository as BuildingRepositoryContract;
use App\Models\Building;

class BuildingRepository extends BaseRepository implements BuildingRepositoryContract
{
    public function __construct(Building $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->withCount('rooms')
            ->orderBy('name')
            ->get();
    }
}
