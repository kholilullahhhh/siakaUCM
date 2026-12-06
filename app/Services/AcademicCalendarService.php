<?php

namespace App\Services;

use App\Repositories\AcademicCalendarRepository;

class AcademicCalendarService extends BaseService
{
    public function __construct(AcademicCalendarRepository $repository)
    {
        parent::__construct($repository);
    }
}
