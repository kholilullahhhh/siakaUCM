<?php

namespace App\Repositories;

use App\Contracts\Repositories\OrganizationPeriodRepository as OrganizationPeriodRepositoryContract;
use App\Models\OrganizationPeriod;

class OrganizationPeriodRepository extends BaseRepository implements OrganizationPeriodRepositoryContract
{
    public function __construct(OrganizationPeriod $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->orderByDesc('start_date')->orderByDesc('id')->get();
    }

    public function activePublished(): ?OrganizationPeriod
    {
        return $this->model->newQuery()
            ->where('status', 'published')
            ->where('is_active', true)
            ->where('start_date', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString()))
            ->orderByDesc('start_date')
            ->first();
    }
}
