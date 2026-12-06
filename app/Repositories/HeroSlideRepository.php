<?php

namespace App\Repositories;

use App\Contracts\Repositories\HeroSlideRepository as HeroSlideRepositoryContract;
use App\Models\HeroSlide;
use Illuminate\Support\Collection;

class HeroSlideRepository extends BaseRepository implements HeroSlideRepositoryContract
{
    public function __construct(HeroSlide $model)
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
