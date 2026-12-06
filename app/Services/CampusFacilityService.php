<?php

namespace App\Services;

use App\Repositories\CampusFacilityRepository;
use App\Services\Concerns\BumpsLandingCache;
use App\Services\Concerns\PublishesLandingContent;

class CampusFacilityService extends BaseService
{
    use BumpsLandingCache, PublishesLandingContent;

    public function __construct(CampusFacilityRepository $repository)
    {
        parent::__construct($repository);
    }
}
