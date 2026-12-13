<?php

namespace App\Services\Frontend;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Domain\Homepage\HomepageLayoutSettings;
use App\Services\News\NewsService;

class ClassicHomepageDataProvider
{
    public function __construct(private NewsService $newsService) {}

    /**
     * @param  array<array-key, mixed>  $settings
     * @return array<string, mixed>
     */
    public function data(array $settings = []): array
    {
        $settings = (new HomepageLayoutSettings)->resolve(HomepageLayoutKey::ClassicNews, $settings);

        return [
            'latestTickerNews' => $settings['show_ticker'] ? $this->newsService->getLatestTickerNews(10) : collect(),
            'leadNews' => $settings['show_lead'] ? $this->newsService->getLeadNews() : collect(),
            'subLeadNews' => $settings['show_lead'] ? $this->newsService->getSubLeadNews() : collect(),
            'sections' => $this->newsService->homepageSections(),
        ];
    }
}
