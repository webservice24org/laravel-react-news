<?php

namespace App\Http\Controllers\Frontend;

use App\Models\VideoCategory;
use App\Models\VideoPost;
use App\Services\Advertisement\AdvertisementService;
use App\Services\News\NewsService;
use App\Services\Video\VideoPostService;

class VideoController extends BaseFrontendController
{
    public function __construct(
        NewsService $newsService,
        AdvertisementService $advertisementService,
        protected VideoPostService $videoService,
    ) {
        parent::__construct(
            $newsService,
            $advertisementService,
        );
    }

    public function index()
    {
        return view(
            'frontend.video.index',
            $this->frontend([

                'videos' => $this->videoService
                    ->paginate(),

                'featuredVideos' => $this->videoService
                    ->featured(6),

            ])
        );
    }

    public function show(VideoPost $video)
    {
        $this->videoService->incrementViews($video);

        return view(
            'frontend.video.show',
            $this->frontend([
                'video' => $video->fresh(),
                'relatedVideos' => $this->videoService->related($video),
                'latestVideos' => $this->videoService
                    ->latest(8),
            ])
        );
    }

    public function category(string $slug)
    {
        $category = VideoCategory::where('slug', $slug)
            ->where('status', true)
            ->firstOrFail();

        return view(
            'frontend.video.category',
            $this->frontend([

                'category' => $category,

                'videos' => $this->videoService
                    ->categoryVideos($category),

                'featuredVideos' => $this->videoService
                    ->featured(6),

            ])
        );
    }
}
