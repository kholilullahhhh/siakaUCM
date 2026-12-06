<?php

namespace App\Repositories;

use App\Contracts\Repositories\NavigationItemRepository as NavigationItemRepositoryContract;
use App\Models\NavigationItem;
use Illuminate\Support\Collection;

class NavigationItemRepository extends BaseRepository implements NavigationItemRepositoryContract
{
    public function __construct(NavigationItem $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->with('parent')->orderBy('location')->orderBy('sort_order')->orderBy('id')->get();
    }

    public function publishedTree(string $location): Collection
    {
        $items = $this->model->newQuery()
            ->published()
            ->where('location', $location)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $this->buildTree($items, null);
    }

    protected function buildTree(Collection $items, ?int $parentId): Collection
    {
        return $items
            ->where('parent_id', $parentId)
            ->map(function ($item) use ($items) {
                $item->setRelation('children', $this->buildTree($items, $item->id));

                return $item;
            })
            ->values();
    }
}
