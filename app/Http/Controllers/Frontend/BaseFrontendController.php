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
    protected function sharedData(): array
    {
        return [

            'latestNews' => $this->newsService->latest(8),

            'mostViewedNews' => $this->newsService->mostViewed(8),

            'ads' => $this->advertisementService->shared(),

        ];
    }

    /**
     * Merge shared frontend data with page-specific data.
     */
    protected function frontend(array $data = []): array
    {
        return array_merge(
            $this->sharedData(),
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
