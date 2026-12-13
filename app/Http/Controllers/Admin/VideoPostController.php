<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVideoPostRequest;
use App\Http\Requests\Admin\UpdateVideoPostRequest;
use App\Models\VideoCategory;
use App\Models\VideoPost;
use App\Services\Video\VideoPostService;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class VideoPostController extends Controller
{
    public function __construct(
        protected VideoPostService $videoPostService
    ) {}

    /**
     * Display all videos.
     */
    public function index()
    {
        return Inertia::render('Admin/VideoPosts/Index', [

            'videos' => VideoPost::query()
                ->latest()
                ->paginate(20),

        ]);
    }

    /**
     * Create page.
     */
    public function create()
    {
        return Inertia::render(
            'Admin/VideoPosts/Create',
            [
                'categories' => VideoCategory::query()
                    ->where('status', true)
                    ->orderBy('name')
                    ->get([
                        'id',
                        'name',
                        'slug',
                    ]),
            ]
        );
    }

    /**
     * Store.
     */
    /**
     * Store.
     */
    public function store(StoreVideoPostRequest $request)
    {
        $this->videoPostService->store($request);

        return redirect()
            ->route('admin.video-posts.index')
            ->with('success', 'Video created successfully.');
    }

    /**
     * Edit page.
     */

    /*
    public function edit(VideoPost $video_post)
    {
        return Inertia::render(
            'Admin/VideoPosts/Edit',
            [

                'video' => $video_post,

            ]
        );
    }
        */

    public function edit(VideoPost $video_post)
    {
        return Inertia::render(
            'Admin/VideoPosts/Edit',
            [
                'video' => $video_post->load('categories'),

                'categories' => VideoCategory::query()
                    ->where('status', true)
                    ->orderBy('name')
                    ->get([
                        'id',
                        'name',
                        'slug',
                    ]),
            ]
        );
    }

    /**
     * Update.
     */
    public function update(
        UpdateVideoPostRequest $request,
        VideoPost $video_post
    ) {
        $this->videoPostService->update(
            $request,
            $video_post
        );

        return redirect()
            ->route('admin.video-posts.index')
            ->with(
                'success',
                'Video updated successfully.'
            );
    }

    /**
     * Remove the specified resource.
     */
    public function destroy(VideoPost $video_post)
    {
        if (
            $video_post->thumbnail &&
            Storage::disk('public')->exists($video_post->thumbnail)
        ) {
            Storage::disk('public')->delete($video_post->thumbnail);
        }

        $video_post->delete();

        return back()->with(
            'success',
            'Video deleted successfully.'
        );
    }
}
