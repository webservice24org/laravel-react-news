<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVideoCategoryRequest;
use App\Http\Requests\Admin\UpdateVideoCategoryRequest;
use App\Models\VideoCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class VideoCategoryController extends Controller
{
    /**
     * Index
     */
    public function index()
    {
        return Inertia::render(
            'Admin/VideoCategory/Index',
            [
                'categories' => VideoCategory::query()
                    ->withCount('videos')
                    ->latest()
                    ->get(),
            ]
        );
    }

    /**
     * Store
     */
    public function store(
        StoreVideoCategoryRequest $request
    ) {
        VideoCategory::create(
            $request->validated()
        );

        Cache::forget('frontend.video_categories');

        return back()->with(
            'success',
            'Video category created successfully.'
        );
    }

    /**
     * Update
     */
    public function update(
        UpdateVideoCategoryRequest $request,
        VideoCategory $videoCategory
    ) {
        $videoCategory->update(
            $request->validated()
        );

        Cache::forget('frontend.video_categories');

        return back()->with(
            'success',
            'Video category updated successfully.'
        );
    }

    /**
     * Delete
     */
    public function destroy(VideoCategory $videoCategory)
    {
        if ($videoCategory->videos()->exists()) {

            return back()->withErrors([
                'delete' => 'This category is assigned to one or more videos. Remove or reassign those videos before deleting this category.',
            ]);

        }

        $videoCategory->delete();

        Cache::forget('frontend.video_categories');

        return back()->with(
            'success',
            'Video category deleted successfully.'
        );
    }

    /**
     * Toggle Status
     */
    public function toggleStatus(
        Request $request,
        VideoCategory $videoCategory
    ) {
        $request->validate([

            'status' => [
                'required',
                'boolean',
            ],

        ]);

        $videoCategory->update([

            'status' => $request->boolean('status'),

        ]);

        return back();
    }
}
