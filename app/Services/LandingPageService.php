<?php

namespace App\Services;

use App\Repositories\LandingPageRepository;
use App\Services\Concerns\PublishesLandingContent;

class LandingPageService extends BaseService
{
    use PublishesLandingContent;

    public function __construct(
        LandingPageRepository $repository,
        protected ContentSanitizerService $sanitizer
    ) {
        parent::__construct($repository);
    }

    public function create(array $data, ?int $actorId = null)
    {
        $data['content'] = $this->sanitizer->sanitize($data['content'] ?? null);
        $data['created_by'] = $actorId ?? auth()->id();
        $result = parent::create($data);
        app(LandingCacheService::class)->bump();

        return $result;
    }

    public function update(int $id, array $data)
    {
        if (array_key_exists('content', $data)) {
            $data['content'] = $this->sanitizer->sanitize($data['content']);
        }

        $result = parent::update($id, $data);
        app(LandingCacheService::class)->bump();

        return $result;
    }
}
