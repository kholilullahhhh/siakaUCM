<?php

namespace App\Services;

use App\Repositories\HeroSlideRepository;
use App\Services\Concerns\BumpsLandingCache;
use App\Services\Concerns\PublishesLandingContent;

class HeroSlideService extends BaseService
{
    use BumpsLandingCache, PublishesLandingContent;

    public function __construct(HeroSlideRepository $repository)
    {
        parent::__construct($repository);
    }
}
