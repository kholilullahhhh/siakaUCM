<?php

namespace App\Services;

use App\Repositories\LandingStatRepository;
use App\Services\Concerns\BumpsLandingCache;
use App\Services\Concerns\PublishesLandingContent;

class LandingStatService extends BaseService
{
    use BumpsLandingCache, PublishesLandingContent;

    public function __construct(LandingStatRepository $repository)
    {
        parent::__construct($repository);
    }
}
