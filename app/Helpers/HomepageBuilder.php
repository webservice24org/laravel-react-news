<?php

declare(strict_types=1);

namespace App\Helpers;

use Illuminate\Support\Collection;

final class HomepageBuilder
{
    /**
     * Homepage section Blade components.
     */
    private const COMPONENTS = [

        /*
        |--------------------------------------------------------------------------
        | News
        |--------------------------------------------------------------------------
        */

        'category-five-split' => 'frontend.components.homepage.category-five-split',

        'category-grid' => 'frontend.components.homepage.category-grid',

        'category-nine-split' => 'frontend.components.homepage.category-nine-split',

        'two-column-featured-list' => 'frontend.components.homepage.two-column-featured',

        'category-four-premium' => 'frontend.components.homepage.category-four-premium',

        'four-category-block' => 'frontend.components.homepage.four-category-block',

        /*
        |--------------------------------------------------------------------------
        | Video
        |--------------------------------------------------------------------------
        */

        'video-grid' => 'frontend.components.homepage.video-grid',

        'video-featured' => 'frontend.components.homepage.video-featured',

        'video-slider' => 'frontend.components.homepage.video-slider',

        /*
        |--------------------------------------------------------------------------
        | Shared
        |--------------------------------------------------------------------------
        */

        'advertisement' => 'frontend.components.homepage.advertisement',

    ];

    /**
     * Resolve Blade component.
     */
    public static function component(string $type): string
    {
        return self::COMPONENTS[$type]
            ?? 'frontend.components.homepage.category-section';
    }

    /**
     * Determine whether a homepage section has content.
     */
    public static function hasContent(object $section): bool
    {
        if ($section->type === 'advertisement') {
            return true;
        }

        if (
            isset($section->news) &&
            $section->news instanceof Collection &&
            $section->news->isNotEmpty()
        ) {
            return true;
        }

        if (
            isset($section->videos) &&
            $section->videos instanceof Collection &&
            $section->videos->isNotEmpty()
        ) {
            return true;
        }

        return false;
    }

    /**
     * Get section title.
     */
    public static function title(object $section): string
    {
        return $section->category?->name
            ?? $section->category_slug
            ?? $section->title
            ?? '';
    }

    /**
     * Group Four Category Blocks.
     */
    public static function groupFourCategoryBlocks(Collection $sections): Collection
    {
        return $sections
            ->filter(fn ($section) => $section->type === 'four-category-block')
            ->chunk(4)
            ->values();
    }
}
