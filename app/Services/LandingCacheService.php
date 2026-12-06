<?php

namespace App\Services;

use App\Models\Setting;

class LandingCacheService
{
    public function version(): int
    {
        return max(1, (int) get_setting('landing.cache_version', '1'));
    }

    public function key(string $prefix): string
    {
        return $prefix.':v'.$this->version();
    }

    public function bump(): void
    {
        $next = $this->version() + 1;

        Setting::updateOrCreate(
            ['key' => 'landing.cache_version'],
            ['value' => (string) $next, 'group' => 'landing', 'type' => 'number', 'label' => 'Versi Cache Landing Page']
        );

        app(SettingService::class)->clearCache();
    }
}
