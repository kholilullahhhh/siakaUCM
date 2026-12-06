<?php

namespace App\Services\Concerns;

use App\Services\LandingCacheService;

trait PublishesLandingContent
{
    public function publish(int $id, ?int $actorId = null)
    {
        $model = $this->repository->find($id);
        $updates = ['status' => 'published'];

        if (in_array('published_at', $model->getFillable(), true)) {
            $updates['published_at'] = now();
        }

        if ($actorId !== null && in_array('published_by', $model->getFillable(), true)) {
            $updates['published_by'] = $actorId;
        }

        $result = $this->repository->update($id, $updates);
        app(LandingCacheService::class)->bump();

        return $result;
    }

    public function unpublish(int $id)
    {
        $model = $this->repository->find($id);
        $updates = ['status' => 'draft'];

        if (in_array('published_at', $model->getFillable(), true)) {
            $updates['published_at'] = null;
        }

        $result = $this->repository->update($id, $updates);
        app(LandingCacheService::class)->bump();

        return $result;
    }

    public function archive(int $id)
    {
        $result = $this->repository->update($id, ['status' => 'archived']);
        app(LandingCacheService::class)->bump();

        return $result;
    }
}
