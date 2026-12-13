<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Advertisement\AdvertisementService;
use App\Services\News\NewsService;

class BaseFrontendController extends Controller
{
    public function __construct(
        protected NewsService $newsService,
        protected AdvertisementService $advertisementService
    ) {
        $this->newsService = $newsService;
        $this->advertisementService = $advertisementService;
    }

    /**
     * Shared frontend data.
     */
    protected function sharedData(array $provided = [], bool $includeSidebarNews = true): array
    {
        $data = [];

        if ($includeSidebarNews && ! array_key_exists('latestNews', $provided)) {
            $data['latestNews'] = $this->newsService->latestForSidebar(8);
        }

        if ($includeSidebarNews && ! array_key_exists('mostViewedNews', $provided)) {
            $data['mostViewedNews'] = $this->newsService->mostViewedForSidebar(8);
        }

        if (! array_key_exists('ads', $provided)) {
            $data['ads'] = $this->advertisementService->shared();
        }

        return $data;
    }

    /**
     * Merge shared frontend data with page-specific data without repeating queries.
     */
    protected function frontend(array $data = [], bool $includeSidebarNews = true): array
    {
        return array_merge(
            $this->sharedData($data, $includeSidebarNews),
            $data
        );
    }

    protected function archivePage(array $data = [])
    {
        return view(
            'frontend.archive',
            $this->frontend($data)
        );
    }
}
