<?php

namespace App\Repositories;

use App\Contracts\Repositories\OrganizationAppointmentRepository as OrganizationAppointmentRepositoryContract;
use App\Models\OrganizationAppointment;

class OrganizationAppointmentRepository extends BaseRepository implements OrganizationAppointmentRepositoryContract
{
    public function __construct(OrganizationAppointment $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['position.period', 'person'])
            ->orderByDesc('start_date')
            ->orderBy('organization_position_id')
            ->get();
    }
}
