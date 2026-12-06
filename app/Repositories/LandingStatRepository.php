<?php

namespace App\Repositories;

use App\Contracts\Repositories\LandingStatRepository as LandingStatRepositoryContract;
use App\Models\LandingStat;
use Illuminate\Support\Collection;

class LandingStatRepository extends BaseRepository implements LandingStatRepositoryContract
{
    public function __construct(LandingStat $model)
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
