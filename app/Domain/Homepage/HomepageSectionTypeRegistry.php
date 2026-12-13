<?php

namespace App\Domain\Homepage;

final class HomepageSectionTypeRegistry
{
    /** @return list<array{key: string, label: string, preview: string, contentType: string}> */
    public static function choices(HomepageLayoutKey $layout): array
    {
        if ($layout !== HomepageLayoutKey::ClassicNews) {
            return [];
        }

        return [
            ['key' => 'category-five-split', 'label' => 'Category Five Split', 'preview' => '/storage/sections/category-five-split.png', 'contentType' => 'news'],
            ['key' => 'category-grid', 'label' => 'Category Grid', 'preview' => '/storage/sections/category-grid.png', 'contentType' => 'news'],
            ['key' => 'category-nine-split', 'label' => 'Category Nine Split', 'preview' => '/storage/sections/category-nine-split.png', 'contentType' => 'news'],
            ['key' => 'category-section', 'label' => 'Category Section', 'preview' => '/storage/sections/category-section.png', 'contentType' => 'news'],
            ['key' => 'four-category-block', 'label' => 'Four Category Block', 'preview' => '/storage/sections/four-category-block.png', 'contentType' => 'news'],
            ['key' => 'two-column-featured-list', 'label' => 'Two Column Featured List', 'preview' => '/storage/sections/two-column-featured-list.png', 'contentType' => 'news'],
            ['key' => 'category-four-premium', 'label' => 'Category Four Premium', 'preview' => '/storage/sections/category-four-premium.png', 'contentType' => 'news'],
            ['key' => 'video-grid', 'label' => 'Video Grid', 'preview' => '/storage/sections/video-grid.png', 'contentType' => 'video'],
            ['key' => 'video-featured', 'label' => 'Featured Video', 'preview' => '/storage/sections/video-featured.png', 'contentType' => 'video'],
            ['key' => 'video-slider', 'label' => 'Video Slider', 'preview' => '/storage/sections/video-slider.png', 'contentType' => 'video'],
        ];
    }

    public static function supports(HomepageLayoutKey $layout, string $type, string $contentType): bool
    {
        foreach (self::choices($layout) as $choice) {
            if ($choice['key'] === $type && $choice['contentType'] === $contentType) {
                return true;
            }
        }

        return false;
    }
}
