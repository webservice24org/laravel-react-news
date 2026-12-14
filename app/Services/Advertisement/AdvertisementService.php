<?php

namespace App\Services\Advertisement;

use App\Models\Advertisement;
use App\Models\Category;
use App\Models\SubCategory;

class AdvertisementService
{
    /**
     * Get advertisement by ad name
     */
    public function byName(string $name)
    {
        return Advertisement::query()
            ->where('status', true)
            ->where('ad_name', $name)
            ->first();
    }

    /**
     * Homepage Advertisement
     */
    public function homepage(string $name)
    {
        return $this->byName($name);
    }

    /**
     * Sidebar Advertisement
     */
    public function sidebar(string $name)
    {
        return $this->byName($name);
    }

    /**
     * Category Advertisement
     */
    public function category(Category $category, string $name)
    {
        return Advertisement::query()

            ->where('status', true)

            ->where('ad_name', $name)

            ->where(function ($query) use ($category) {

                $query->where('is_global', true)

                    ->orWhereHas('categories', function ($q) use ($category) {

                        $q->where('categories.id', $category->id);

                    });

            })

            ->first();
    }

    /**
     * Sub Category Advertisement
     */
    public function subCategory(SubCategory $subCategory, string $name)
    {
        return Advertisement::query()

            ->where('status', true)

            ->where('ad_name', $name)

            ->where(function ($query) use ($subCategory) {

                $query->where('is_global', true)

                    ->orWhereHas('subCategories', function ($q) use ($subCategory) {

                        $q->where('sub_categories.id', $subCategory->id);

                    });

            })

            ->first();
    }

    /**
     * Article Advertisement
     */
    public function article(string $name)
    {
        return $this->byName($name);
    }

    public function shared(): array
    {
        $placements = [
            'header' => 'header',
            'global_header_bottom' => 'Global Header Bottom',
            'single_news_below_article' => 'Single Page Below Article',
            'below_lead_news_grid' => 'Below Lead News Grid',
            'sidebar_top' => 'Home Right Sidebar One',
            'global_sidebar_one' => 'Global Sidebar One',
            'global_sidebar_two' => 'Global Sidebar Two',
            'footer' => 'Global Before Footer',
        ];

        $ads = Advertisement::query()
            ->where('status', true)
            ->whereIn('ad_name', array_values($placements))
            ->orderBy('id')
            ->get()
            ->unique('ad_name')
            ->keyBy('ad_name');

        $shared = [];
        foreach ($placements as $key => $name) {
            $shared[$key] = $ads->get($name);
        }

        return $shared;
    }

    /**
     * Load global homepage placements together instead of issuing one query per slot.
     *
     * @param  list<string>  $names
     * @return array<string, Advertisement>
     */
    public function homeSections(array $names): array
    {
        if ($names === []) {
            return [];
        }

        return Advertisement::active()
            ->where('is_global', true)
            ->whereIn('ad_name', array_values(array_unique($names)))
            ->orderBy('id')
            ->get()
            ->unique('ad_name')
            ->keyBy('ad_name')
            ->all();
    }

    public function homeSection(string $adName, ?int $categoryId = null): ?Advertisement
    {
        if ($categoryId) {

            $categoryAd = Advertisement::active()
                ->where('ad_name', $adName)
                ->whereHas('categories', function ($q) use ($categoryId) {

                    $q->where('categories.id', $categoryId);

                })
                ->first();

            if ($categoryAd) {
                return $categoryAd;
            }
        }

        return Advertisement::active()
            ->where('ad_name', $adName)
            ->where('is_global', true)
            ->first();
    }

    public function archiveBottom(?Category $category = null): ?Advertisement
    {
        return Advertisement::query()
            ->active()
            ->where('ad_name', 'Category Below Grid')
            ->where(function ($query) use ($category) {

                $query->where('is_global', true);

                if ($category) {
                    $query->orWhereHas('categories', function ($q) use ($category) {
                        $q->where('categories.id', $category->id);
                    });
                }

            })
            ->first();
    }
}
