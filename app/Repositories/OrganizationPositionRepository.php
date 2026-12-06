<?php

namespace App\Repositories;

use App\Contracts\Repositories\OrganizationPositionRepository as OrganizationPositionRepositoryContract;
use App\Models\OrganizationPosition;
use Illuminate\Support\Collection;

class OrganizationPositionRepository extends BaseRepository implements OrganizationPositionRepositoryContract
{
    public function __construct(OrganizationPosition $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['period', 'parent'])
            ->orderBy('organization_period_id')
            ->orderBy('level')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function byPeriod(int $periodId, bool $publishedOnly = false): Collection
    {
        $query = $this->model->newQuery()
            ->with([
                'parent',
                'appointments' => fn ($q) => $q->orderByDesc('start_date'),
                'appointments.person',
            ])
            ->where('organization_period_id', $periodId)
            ->orderBy('level')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($publishedOnly) {
            $query->where('status', 'published')->where('is_visible', true);
        }

        return $query->get();
    }
}
