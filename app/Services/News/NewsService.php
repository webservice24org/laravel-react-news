<?php

namespace App\Services\News;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Models\Category;
use App\Models\NewsPost;
use App\Models\SubCategory;
use App\Models\Tag;
use App\Models\User;
use App\Services\Advertisement\AdvertisementService;
use App\Services\Frontend\HomepageSectionRepository;
use App\Services\Video\VideoPostService;
use Carbon\Carbon;

class NewsService
{
    public function __construct(
        protected AdvertisementService $advertisementService,
        protected VideoPostService $videoPostService

    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Homepage Builder
    |--------------------------------------------------------------------------
    */

    public function homepageSections()
    {
        $sections = app(HomepageSectionRepository::class)
            ->forPublic(HomepageLayoutKey::ClassicNews)
            ->with([
                'category',
                'advertisement' => fn($query) => $query->where('status', true),
            ])
            ->get();

        // Iterate over the Eloquent models directly instead of passing a
        // model-typed callback to Collection::map(). This avoids the
        // stdClass/HomeSection callable type mismatch reported by static analysis.
        foreach ($sections as $section) {
            switch ($section->content_type) {
                case 'news':
                    $section->news = $section->category_slug
                        ? $this->getCategoryNews(
                            $section->category_slug,
                            (int) $section->limit
                        )
                        : collect();
                    break;

                case 'video':
                    $section->videos = $this->videoPostService->homepageVideos(
                        $section->type,
                        (int) $section->limit,
                        $section->video_category_id
                    );
                    break;

                case 'gallery':
                    $section->gallery = collect();
                    break;

                case 'podcast':
                    $section->podcasts = collect();
                    break;
            }
        }

        return $sections;
    }

    /*
    |--------------------------------------------------------------------------
    | Homepage
    |--------------------------------------------------------------------------
    */

    /**
     * Latest published news used by the homepage breaking-news ticker.
     */
    public function getLatestTickerNews(int $limit = 10)
    {
        return NewsPost::query()
            ->select([
                'id',
                'news_title',
                'slug',
                'published_at',
            ])
            ->published()
            ->where('is_active', true)
            ->whereNotNull('published_at')
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    public function getLeadNews(int $limit = 10)
    {
        return NewsPost::query()
            ->with(['categories', 'author'])
            ->published()
            ->where('is_lead', true)
            ->where('is_active', true)
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    public function getSubLeadNews(int $limit = 5)
    {
        return NewsPost::query()
            ->with(['categories', 'author'])
            ->published()
            ->where('is_sub_lead', true)
            ->where('is_active', true)
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    public function getCategoryNews(string $slug, int $limit = 5)
    {
        return NewsPost::query()
            ->with(['categories', 'author'])
            ->published()
            ->where('is_active', true)
            ->whereHas('categories', function ($query) use ($slug) {
                $query->where('slug', $slug);
            })
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | Single News
    |--------------------------------------------------------------------------
    */

    public function loadNews(NewsPost $news): NewsPost
    {
        $news->load([
            'categories',
            'subCategories',
            'tags',
            'author.profile',
        ]);

        $news->increment('view_count');

        return $news;
    }

    public function related(NewsPost $news, int $limit = 6)
    {
        $categoryIds = $news->categories->pluck('id');

        if ($categoryIds->isEmpty()) {
            return collect();
        }

        return NewsPost::query()
            ->select(['id', 'slug', 'news_title', 'news_thumbnail', 'published_at', 'view_count'])
            ->where('status', 'published')
            ->where('is_active', true)
            ->where('id', '!=', $news->id)
            ->whereHas('categories', function ($query) use ($categoryIds) {
                $query->whereIn('categories.id', $categoryIds);
            })
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    public function previous(NewsPost $news): ?NewsPost
    {
        return NewsPost::query()
            ->select(['id', 'slug', 'news_title'])
            ->where('status', 'published')
            ->where('is_active', true)
            ->where('id', '<', $news->id)
            ->latest('id')
            ->first();
    }

    public function next(NewsPost $news): ?NewsPost
    {
        return NewsPost::query()
            ->select(['id', 'slug', 'news_title'])
            ->where('status', 'published')
            ->where('is_active', true)
            ->where('id', '>', $news->id)
            ->oldest('id')
            ->first();
    }

    public function findBySlug(string $slug): NewsPost
    {
        return NewsPost::query()
            ->with([
                'categories',
                'subCategories',
                'tags',
                'author.profile',
            ])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->where('is_active', true)
            ->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    */

    public function latestForSidebar(int $limit = 5, ?int $excludeId = null)
    {
        return NewsPost::query()
            ->select(['id', 'slug', 'news_title', 'news_thumbnail', 'published_at', 'view_count'])
            ->when($excludeId, fn($query) => $query->where('id', '!=', $excludeId))
            ->published()
            ->where('is_active', true)
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    public function mostViewedForSidebar(int $limit = 5, ?int $excludeId = null)
    {
        return NewsPost::query()
            ->select(['id', 'slug', 'news_title', 'news_thumbnail', 'published_at', 'view_count'])
            ->when($excludeId, fn($query) => $query->where('id', '!=', $excludeId))
            ->published()
            ->where('is_active', true)
            ->orderByDesc('view_count')
            ->take($limit)
            ->get();
    }

    public function latest(int $limit = 5, ?int $excludeId = null)
    {
        return NewsPost::query()
            ->select(['id', 'user_id', 'slug', 'news_title', 'news_thumbnail', 'published_at', 'view_count'])
            ->with('categories')
            ->when($excludeId, function ($query) use ($excludeId) {
                $query->where('id', '!=', $excludeId);
            })
            ->published()
            ->where('is_active', true)
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    public function mostViewed(int $limit = 5, ?int $excludeId = null)
    {
        return NewsPost::query()
            ->select(['id', 'user_id', 'slug', 'news_title', 'news_thumbnail', 'published_at', 'view_count'])
            ->with('categories')
            ->when($excludeId, function ($query) use ($excludeId) {
                $query->where('id', '!=', $excludeId);
            })
            ->published()
            ->where('is_active', true)
            ->orderByDesc('view_count')
            ->take($limit)
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | Archive Pages
    |--------------------------------------------------------------------------
    */

    public function categoryArchive(Category $category, int $perPage = 12)
    {
        return NewsPost::query()
            ->select(['id', 'slug', 'news_title', 'news_thumbnail', 'published_at'])
            ->where('status', 'published')
            ->where('is_active', true)
            ->whereHas('categories', function ($query) use ($category) {
                $query->where('categories.id', $category->id);
            })
            ->latest('published_at')
            ->paginate($perPage);
    }

    public function subCategoryArchive(SubCategory $subCategory, int $perPage = 12)
    {
        return NewsPost::query()
            ->select(['id', 'slug', 'news_title', 'news_thumbnail', 'published_at'])
            ->where('status', 'published')
            ->where('is_active', true)
            ->whereHas('subCategories', function ($query) use ($subCategory) {
                $query->where('sub_categories.id', $subCategory->id);
            })
            ->latest('published_at')
            ->paginate($perPage);
    }

    public function authorArchive(User $author, int $perPage = 12)
    {
        return NewsPost::query()
            ->with(['categories', 'author'])
            ->where('status', 'published')
            ->where('is_active', true)
            ->where('user_id', $author->id)
            ->latest('published_at')
            ->paginate($perPage);
    }

    public function findAuthor(int $id): User
    {
        return User::query()
            ->with('profile')
            ->withCount([
                'newsPosts' => function ($query) {
                    $query->where('status', 'published');
                },
            ])
            ->findOrFail($id);
    }

    /**
     * Published news for a selected calendar month in the application timezone.
     */
    public function monthArchive(Carbon $month, int $perPage = 12)
    {
        return NewsPost::query()
            ->with(['categories', 'author'])
            ->published()
            ->where('is_active', true)
            ->whereBetween('published_at', [
                $month->copy()->startOfMonth(),
                $month->copy()->endOfMonth(),
            ])
            ->orderByDesc('is_lead')
            ->latest('published_at')
            ->paginate($perPage);
    }

    /**
     * Archive by date.
     */
    public function archiveByDate(string $date, int $perPage = 12)
    {
        return NewsPost::query()
            ->with(['categories', 'author'])
            ->published()
            ->whereDate('published_at', Carbon::parse($date))
            ->latest('published_at')
            ->paginate($perPage);
    }

    /**
     * Archive page title.
     */
    public function archiveTitle(string $date): string
    {
        return Carbon::parse($date)
            ->translatedFormat('d F Y');
    }

    public function searchArchive(string $search = '')
    {
        $search = trim($search);

        return NewsPost::query()
            ->with([
                'author:id,name',
                'categories:id,name,slug',
                'tags:id,name',
            ])
            ->published()

            ->when($search, function ($query) use ($search) {

                $query->where(function ($query) use ($search) {

                    $query->where('news_title', 'LIKE', "%{$search}%")
                        ->orWhere('hanger_title', 'LIKE', "%{$search}%")
                        ->orWhere('news_description', 'LIKE', "%{$search}%")
                        ->orWhere('meta_title', 'LIKE', "%{$search}%")
                        ->orWhere('meta_description', 'LIKE', "%{$search}%")

                        ->orWhereHas('categories', function ($q) use ($search) {
                            $q->where('name', 'LIKE', "%{$search}%");
                        })

                        ->orWhereHas('tags', function ($q) use ($search) {
                            $q->where('name', 'LIKE', "%{$search}%");
                        });

                });

            })

            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();
    }

    public function tagArchive(Tag $tag)
    {
        return NewsPost::query()
            ->with([
                'author',
                'categories',
                'tags',
            ])
            ->published()
            ->whereHas('tags', function ($query) use ($tag) {
                $query->where('tags.id', $tag->id);
            })
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | Authors
    |--------------------------------------------------------------------------
    */

    public function topWriters(int $limit = 10)
    {
        return User::query()
            ->with('profile')
            ->withCount([
                'newsPosts' => function ($query) {
                    $query->where('status', 'published');
                },
            ])
            ->orderByDesc('news_posts_count')
            ->take($limit)
            ->get();
    }
}
