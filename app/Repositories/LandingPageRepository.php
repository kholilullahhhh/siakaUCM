<?php

namespace App\Repositories;

use App\Contracts\Repositories\LandingPageRepository as LandingPageRepositoryContract;
use App\Models\LandingPage;

class LandingPageRepository extends BaseRepository implements LandingPageRepositoryContract
{
    public function __construct(LandingPage $model)
    {
        parent::__construct($model);
    }

    public function publishedByKey(string $key): ?LandingPage
    {
        return $this->model->newQuery()->published()->where('page_key', $key)->first();
    }
}
