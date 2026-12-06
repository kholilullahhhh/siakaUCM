<?php

namespace App\Repositories;

use App\Contracts\Repositories\SemesterRepository as SemesterRepositoryContract;
use App\Models\Semester;

class SemesterRepository extends BaseRepository implements SemesterRepositoryContract
{
    public function __construct(Semester $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with('academicYear')
            ->orderByDesc('start_date')
            ->get();
    }

    public function deactivateAll(?int $exceptId = null): void
    {
        $query = $this->model->newQuery();

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        $query->update(['is_active' => false]);
    }
}
