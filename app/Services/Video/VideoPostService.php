<?php

namespace App\Services\Video;

use App\Http\Requests\Admin\StoreVideoPostRequest;
use App\Http\Requests\Admin\UpdateVideoPostRequest;
use App\Models\VideoCategory;
use App\Models\VideoPost;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class VideoPostService
{
    /**
     * Store Video
     */
    public function store(StoreVideoPostRequest $request): VideoPost
    {
        $data = $request->validated();

        /*
        |--------------------------------------------------------------------------
        | Categories
        |--------------------------------------------------------------------------
        */

        $categories = $data['categories'] ?? [];

        unset($data['categories']);

        /*
        |--------------------------------------------------------------------------
        | Upload Thumbnail
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('thumbnail')) {

            $data['thumbnail'] = $request
                ->file('thumbnail')
                ->store('videos/thumbnails', 'public');
        }

        /*
        |--------------------------------------------------------------------------
        | Publish Date
        |--------------------------------------------------------------------------
        */

        $data['published_at'] = filled($data['published_at'] ?? null)
            ? Carbon::parse($data['published_at'])
            : now();

        /*
        |--------------------------------------------------------------------------
        | Author
        |--------------------------------------------------------------------------
        */

        $data['user_id'] = Auth::id();

        /*
        |--------------------------------------------------------------------------
        | Default Views
        |--------------------------------------------------------------------------
        */

        $data['view_count'] = 0;

        $video = VideoPost::create($data);

        /*
        |--------------------------------------------------------------------------
        | Categories
        |--------------------------------------------------------------------------
        */

        $video->categories()->sync($categories);

        return $video;
    }

    /**
     * Update Video
     */
    public function update(
        UpdateVideoPostRequest $request,
        VideoPost $video
    ): VideoPost {

        $data = $request->validated();

        /*
        |--------------------------------------------------------------------------
        | Categories
        |--------------------------------------------------------------------------
        */

        $categories = $data['categories'] ?? [];

        unset($data['categories']);

        /*
        |--------------------------------------------------------------------------
        | Replace Thumbnail
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('thumbnail')) {

            if (
                $video->thumbnail &&
                Storage::disk('public')->exists($video->thumbnail)
            ) {
                Storage::disk('public')->delete($video->thumbnail);
            }

            $data['thumbnail'] = $request
                ->file('thumbnail')
                ->store('videos/thumbnails', 'public');

        } else {

            $data['thumbnail'] = $video->thumbnail;
        }

        /*
        |--------------------------------------------------------------------------
        | Publish Date
        |--------------------------------------------------------------------------
        */

        $data['published_at'] = filled($data['published_at'] ?? null)
            ? Carbon::parse($data['published_at'])
            : $video->published_at ?? now();

        $video->update($data);

        /*
        |--------------------------------------------------------------------------
        | Categories
        |--------------------------------------------------------------------------
        */

        $video->categories()->sync($categories);

        return $video;
    }

    /**
     * Videos listing page.
     */
    public function paginate(int $perPage = 12): LengthAwarePaginator
    {
        return VideoPost::query()
            ->where('status', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->paginate($perPage);
    }

    /**
     * Featured videos.
     */
    public function featured(int $limit = 6): Collection
    {
        return VideoPost::query()
            ->where('status', true)
            ->where('is_featured', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    /**
     * Latest videos.
     */
    public function latest(int $limit = 8): Collection
    {
        return VideoPost::query()
            ->where('status', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    /**
     * Related videos.
     *
     * Currently returns videos of the same type.
     * Later this can be replaced with category/tag based logic.
     */
    public function related(
        VideoPost $video,
        int $limit = 6
    ): Collection {
        return VideoPost::query()
            ->where('id', '!=', $video->id)
            ->where('status', true)
            ->where('video_type', $video->video_type)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    /**
     * Increase view count.
     */
    public function incrementViews(VideoPost $video): void
    {
        $video->increment('view_count');
    }

    public function homepageVideos(
        string $layout,
        int $limit = 6,
        ?int $videoCategoryId = null
    ) {
        $query = VideoPost::query()
            ->where('status', true);

        /*
        |--------------------------------------------------------------------------
        | Filter by Video Category (optional)
        |--------------------------------------------------------------------------
        */

        if ($videoCategoryId) {

            $query->whereHas('categories', function ($q) use ($videoCategoryId) {
                $q->where('video_categories.id', $videoCategoryId);
            });

        }

        return $query
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    public function categoryVideos(
        VideoCategory $category,
        int $perPage = 18
    ): LengthAwarePaginator {

        return VideoPost::query()

            ->where('status', true)

            ->whereHas(
                'categories',
                fn ($query) => $query->where(
                    'video_categories.id',
                    $category->id
                )
            )

            ->latest('published_at')

            ->paginate($perPage)

            ->withQueryString();

    }
}
