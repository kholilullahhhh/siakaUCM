<?php

namespace App\Repositories;

use App\Contracts\Repositories\AcademicYearRepository as AcademicYearRepositoryContract;
use App\Models\AcademicYear;

class AcademicYearRepository extends BaseRepository implements AcademicYearRepositoryContract
{
    public function __construct(AcademicYear $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()->orderByDesc('start_date')->get();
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
