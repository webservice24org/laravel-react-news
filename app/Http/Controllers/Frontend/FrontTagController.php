<?php

namespace App\Http\Controllers\Frontend;

use App\Models\Tag;
use App\Services\Advertisement\AdvertisementService;
use App\Services\Archive\ArchivePageService;
use App\Services\News\NewsService;

class FrontTagController extends BaseFrontendController
{
    public function __construct(
        protected NewsService $newsService,
        protected AdvertisementService $advertisementService
    ) {
        $this->newsService = $newsService;
        $this->advertisementService = $advertisementService;
    }

    /**
     * Tag Archive
     */
    public function show(Tag $tag)
    {
        return $this->archivePage(

            ArchivePageService::make(

                title: $tag->name,

                archive: $this->newsService->tagArchive($tag),

                description: "News tagged with {$tag->name}",

                breadcrumb: [
                    [
                        'title' => 'Tags',
                        'url' => route('tag.show', $tag->slug),
                    ],
                ],

                extra: [
                    'tag' => $tag,
                ]

            )

        );
    }
}
