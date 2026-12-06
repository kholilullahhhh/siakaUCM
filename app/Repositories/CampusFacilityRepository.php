<?php

namespace App\Repositories;

use App\Contracts\Repositories\CampusFacilityRepository as CampusFacilityRepositoryContract;
use App\Models\CampusFacility;
use Illuminate\Support\Collection;

class CampusFacilityRepository extends BaseRepository implements CampusFacilityRepositoryContract
{
    public function __construct(CampusFacility $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->orderBy('sort_order')->orderBy('id')->get();
    }

    public function published(): Collection
    {
        return $this->model->newQuery()->published()->orderBy('sort_order')->orderBy('id')->get();
    }
}
