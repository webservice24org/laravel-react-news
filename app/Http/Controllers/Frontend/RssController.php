<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\NewsPost;
use App\Models\SeoSetting;
use App\Models\User;

class RssController extends Controller
{
    public function index()
    {
        $seo = SeoSetting::first();

        $news = NewsPost::published()
            ->latest('published_at')
            ->take(30)
            ->get();

        return response()
            ->view('rss.feed', compact('news', 'seo'))
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function category($slug)
    {
        $seo = SeoSetting::first();

        $category = Category::whereSlug($slug)->firstOrFail();

        $news = NewsPost::published()
            ->whereHas('categories', function ($q) use ($category) {
                $q->where('categories.id', $category->id);
            })
            ->latest('published_at')
            ->take(30)
            ->get();

        return response()
            ->view('rss.category', compact(
                'news',
                'seo',
                'category'
            ))
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function author($id)
    {
        $seo = SeoSetting::first();

        $author = User::findOrFail($id);

        $news = NewsPost::published()
            ->where('user_id', $author->id)
            ->latest('published_at')
            ->take(30)
            ->get();

        return response()
            ->view('rss.author', compact(
                'news',
                'seo',
                'author'
            ))
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
