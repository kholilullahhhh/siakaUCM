<?php

namespace App\Services;

use App\Repositories\GalleryItemRepository;
use App\Services\Concerns\BumpsLandingCache;
use App\Services\Concerns\PublishesLandingContent;

class GalleryItemService extends BaseService
{
    use BumpsLandingCache, PublishesLandingContent;

    public function __construct(GalleryItemRepository $repository)
    {
        parent::__construct($repository);
    }
}
