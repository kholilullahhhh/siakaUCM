<?php

namespace App\Repositories;

use App\Contracts\Repositories\AcademicCalendarRepository as AcademicCalendarRepositoryContract;
use App\Models\AcademicCalendar;

class AcademicCalendarRepository extends BaseRepository implements AcademicCalendarRepositoryContract
{
    public function __construct(AcademicCalendar $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with('semester')
            ->orderByDesc('start_date')
            ->get();
    }
}
