<?php

namespace App\Http\Controllers\Frontend;

use App\Models\NewsPost;
use App\Services\Archive\ArchivePageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SearchController extends BaseFrontendController
{
    /**
     * Search Result Page
     */
    public function index(Request $request)
    {
        $search = trim($request->q ?? '');

        return $this->archivePage(

            ArchivePageService::make(

                title: $search
                    ? "Search : {$search}"
                    : 'Search Results',

                archive: $this->newsService->searchArchive($search),
                belowGridAd: $this->advertisementService->archiveBottom(),

                description: $search
                    ? "Search results for \"{$search}\""
                    : null,

                breadcrumb: [
                    [
                        'title' => 'Search',
                        'url' => route('search'),
                    ],
                ],

                extra: [
                    'search' => $search,
                ]

            )

        );
    }

    /**
     * Live Search Suggestions
     */
    public function suggestions(Request $request)
    {
        $search = trim($request->q ?? '');

        if (strlen($search) < 2) {
            return response()->json([]);
        }

        $query = function () use ($search) {

            return NewsPost::query()

                ->published()

                ->where(function ($query) use ($search) {

                    $query->where('news_title', 'LIKE', "%{$search}%")
                        ->orWhere('hanger_title', 'LIKE', "%{$search}%")
                        ->orWhere('news_description', 'LIKE', "%{$search}%")

                        ->orWhereHas('categories', function ($q) use ($search) {
                            $q->where('name', 'LIKE', "%{$search}%");
                        })

                        ->orWhereHas('tags', function ($q) use ($search) {
                            $q->where('name', 'LIKE', "%{$search}%");
                        });

                })

                ->latest('published_at')

                ->take(8)

                ->get([
                    'id',
                    'slug',
                    'news_title',
                    'news_thumbnail',
                    'published_at',
                ])

                ->map(function ($item) {

                    return [

                        'id' => $item->id,

                        'title' => $item->news_title,

                        'slug' => $item->slug,

                        'image' => $item->news_thumbnail
                            ? asset('storage/'.$item->news_thumbnail)
                            : asset('images/fallback-news.jpg'),

                        'date' => format_date($item->published_at),

                    ];

                });

        };

        // Cache only for searches with 3 or more characters
        $news = strlen($search) >= 3
            ? Cache::remember(
                'search_suggestions_'.md5(strtolower($search)),
                now()->addMinute(),
                $query
            )
            : $query();

        return response()->json($news);
    }
}
