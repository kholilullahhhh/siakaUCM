<?php

namespace App\Repositories;

use App\Contracts\Repositories\GalleryCategoryRepository as GalleryCategoryRepositoryContract;
use App\Models\GalleryCategory;

class GalleryCategoryRepository extends BaseRepository implements GalleryCategoryRepositoryContract
{
    public function __construct(GalleryCategory $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->orderBy('name')->get();
    }
}
