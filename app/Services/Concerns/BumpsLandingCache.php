<?php

namespace App\Services\Concerns;

use App\Services\LandingCacheService;

trait BumpsLandingCache
{
    public function create(array $data)
    {
        $result = parent::create($data);
        app(LandingCacheService::class)->bump();

        return $result;
    }

    public function update(int $id, array $data)
    {
        $result = parent::update($id, $data);
        app(LandingCacheService::class)->bump();

        return $result;
    }

    public function delete(int $id)
    {
        $result = parent::delete($id);
        app(LandingCacheService::class)->bump();

        return $result;
    }
}
