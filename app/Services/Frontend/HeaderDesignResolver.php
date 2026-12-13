<?php

namespace App\Services\Frontend;

use App\Models\HeaderSetting;
use Illuminate\Support\Facades\Cache;

class HeaderDesignResolver
{
    private const CACHE_KEY = 'frontend.header.active_design';

    private const ENABLED_CACHE_KEY = 'frontend.header.enabled';

    public function activeDesign(): string
    {
        return Cache::remember(
            self::CACHE_KEY,
            now()->addHours(12),
            function (): string {
                $design = HeaderSetting::activeDesign();

                return in_array(
                    $design,
                    HeaderSetting::availableDesigns(),
                    true
                )
                    ? $design
                    : HeaderSetting::DESIGN_ONE;
            }
        );
    }

    public function isEnabled(): bool
    {
        return Cache::remember(
            self::ENABLED_CACHE_KEY,
            now()->addHours(12),
            fn (): bool => HeaderSetting::isEnabled()
        );
    }

    public function view(): string
    {
        $design = $this->activeDesign();

        $view = "partials.headers.{$design}";

        return view()->exists($view)
            ? $view
            : 'partials.headers.design-1';
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::ENABLED_CACHE_KEY);
    }
}
