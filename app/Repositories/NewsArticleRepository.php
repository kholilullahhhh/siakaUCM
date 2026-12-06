<?php

namespace App\Repositories;

use App\Contracts\Repositories\NewsArticleRepository as NewsArticleRepositoryContract;
use App\Models\NewsArticle;
use Illuminate\Support\Collection;

class NewsArticleRepository extends BaseRepository implements NewsArticleRepositoryContract
{
    public function __construct(NewsArticle $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with('category')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();
    }

    public function published(): Collection
    {
        return $this->model->newQuery()
            ->published()
            ->with('category')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();
    }
}
