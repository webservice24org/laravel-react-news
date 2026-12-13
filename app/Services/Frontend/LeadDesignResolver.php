<?php

namespace App\Services\Frontend;

use App\Models\LeadDesignSetting;
use Illuminate\Support\Facades\Cache;

class LeadDesignResolver
{
    private const CACHE_KEY = 'frontend.lead.active_design';

    public function activeDesign(): string
    {
        return Cache::remember(
            self::CACHE_KEY,
            now()->addHours(12),
            function (): string {
                $design = LeadDesignSetting::activeDesign();

                return in_array(
                    $design,
                    LeadDesignSetting::availableDesigns(),
                    true
                )
                    ? $design
                    : LeadDesignSetting::DESIGN_ONE;
            }
        );
    }

    public function view(): string
    {
        $view = "frontend.components.lead.designs.{$this->activeDesign()}";

        return view()->exists($view)
            ? $view
            : 'frontend.components.lead.designs.design-1';
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
