<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\SeoSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    /**
     * Sitemap Index
     */
    public function index()
    {
        return response()
            ->view('sitemap.index')
            ->header('Content-Type', 'application/xml');
    }

    /**
     * News Sitemap
     */
    public function news()
    {
        $news = NewsPost::published()
            ->latest('published_at')
            ->get();

        return response()
            ->view('sitemap.news', compact('news'))
            ->header('Content-Type', 'application/xml');
    }

    /**
     * Category Sitemap
     */
    public function categories()
    {
        $categories = Category::all();

        return response()
            ->view('sitemap.categories', compact('categories'))
            ->header('Content-Type', 'application/xml');
    }

    /**
     * Page Sitemap
     */
    public function pages()
    {
        $pages = Page::where('status', true)->get();

        return response()
            ->view('sitemap.pages', compact('pages'))
            ->header('Content-Type', 'application/xml');
    }

    /**
     * Google News Sitemap
     */
    public function googleNews()
    {
        $seo = Cache::remember(
            'seo.settings',
            now()->addHours(6),
            fn () => SeoSetting::first()
        );

        $news = NewsPost::published()
            ->where('published_at', '>=', Carbon::now()->subDays(2))
            ->latest('published_at')
            ->get();

        return response()
            ->view(
                'sitemap.google-news',
                compact('news', 'seo')
            )
            ->header('Content-Type', 'application/xml');
    }
}
