<?php

namespace App\Repositories;

use App\Contracts\Repositories\GalleryItemRepository as GalleryItemRepositoryContract;
use App\Models\GalleryItem;
use Illuminate\Support\Collection;

class GalleryItemRepository extends BaseRepository implements GalleryItemRepositoryContract
{
    public function __construct(GalleryItem $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->with('category')->orderBy('sort_order')->orderBy('id')->get();
    }

    public function published(): Collection
    {
        return $this->model->newQuery()->published()->with('category')->orderBy('sort_order')->orderBy('id')->get();
    }
}
