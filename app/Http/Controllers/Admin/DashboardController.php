<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsPost;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $canViewAnalytics = $user !== null && ($user->hasRole('Admin') || $user->can('analytics.view'));
        $range = $request->query('range', 'Daily');
        $now = Carbon::now();

        $trafficData = [];
        $periods = match ($range) {
            'Daily' => 24,
            'Weekly' => 7,
            'Monthly' => $now->daysInMonth,
            'Yearly' => 12,
            default => 12,
        };

        if ($canViewAnalytics) {
            for ($i = 1; $i <= $periods; $i++) {
                $trafficData[] = [
                    'period' => match ($range) {
                        'Daily' => $i.'h',
                        'Weekly' => 'Day '.$i,
                        'Monthly' => $i.'th',
                        'Yearly' => 'Month '.$i,
                        default => $i,
                    },
                    'visitors' => rand(50, 500),
                ];
            }
        }

        $totalPosts = $canViewAnalytics
            ? NewsPost::count()
            : $user?->newsPosts()->count() ?? 0;
        $totalAuthors = $canViewAnalytics ? User::count() : ($user ? 1 : 0);
        $totalVisitors = $canViewAnalytics ? $totalPosts * rand(3, 7) : 0;

        $mostViewedQuery = NewsPost::query()->orderByDesc('view_count');
        if (! $canViewAnalytics && $user) {
            $mostViewedQuery->where('user_id', $user->getKey());
        }

        $mostViewedPosts = $mostViewedQuery
            ->take(10)
            ->get(['id', 'news_title as title', 'view_count', 'user_id'])
            ->map(fn ($post) => [
                'id' => $post->id,
                'title' => $post->title,
                'view_count' => $post->view_count,
                'author' => $post->author->name ?? 'Unknown',
            ]);

        $journalistsQuery = User::query();
        if (! $canViewAnalytics && $user) {
            $journalistsQuery->whereKey($user->getKey());
        }

        $activeJournalists = $journalistsQuery
            ->withCount(['newsPosts as current_posts' => function ($query) use ($range, $now) {
                match ($range) {
                    'Daily' => $query->whereDate('created_at', $now->toDateString()),
                    'Weekly' => $query->whereBetween('created_at', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()]),
                    'Monthly' => $query->whereMonth('created_at', $now->month)->whereYear('created_at', $now->year),
                    'Yearly' => $query->whereYear('created_at', $now->year),
                    default => null,
                };
            }])
            ->orderByDesc('current_posts')
            ->take(10)
            ->get(['id', 'name']);

        $visitorRegions = $canViewAnalytics ? [
            ['region' => 'United States', 'count' => rand(50, 300)],
            ['region' => 'India', 'count' => rand(50, 300)],
            ['region' => 'Bangladesh', 'count' => rand(50, 300)],
            ['region' => 'Germany', 'count' => rand(20, 150)],
            ['region' => 'Brazil', 'count' => rand(10, 100)],
        ] : [];

        $trendingQuery = NewsPost::selectRaw('categories.name as category, SUM(view_count) as views')
            ->join('category_news_post', 'category_news_post.news_post_id', 'news_posts.id')
            ->join('categories', 'categories.id', 'category_news_post.category_id');

        if (! $canViewAnalytics && $user) {
            $trendingQuery->where('news_posts.user_id', $user->getKey());
        }

        $trendingCategories = $trendingQuery
            ->groupBy('categories.name')
            ->orderByDesc('views')
            ->take(6)
            ->get()
            ->map(fn ($category) => ['category' => $category->category, 'views' => $category->views]);

        $viralQuery = NewsPost::query()->orderByDesc('view_count');
        if (! $canViewAnalytics && $user) {
            $viralQuery->where('user_id', $user->getKey());
        }

        $viralArticles = $viralQuery
            ->take(5)
            ->get(['id', 'news_title as title', 'view_count', 'user_id'])
            ->map(fn ($post) => [
                'id' => $post->id,
                'title' => $post->title,
                'view_count' => $post->view_count,
                'author' => $post->author->name ?? 'Unknown',
            ]);

        $realtimeVisitors = $canViewAnalytics ? rand(100, 500) : 0;

        return Inertia::render('dashboard', [
            'canViewAnalytics' => $canViewAnalytics,
            'totalPosts' => $totalPosts,
            'totalAuthors' => $totalAuthors,
            'totalVisitors' => $totalVisitors,
            'mostViewedPosts' => $mostViewedPosts,
            'trafficData' => $trafficData,
            'activeJournalists' => $activeJournalists,
            'realtimeVisitors' => $realtimeVisitors,
            'visitorRegions' => $visitorRegions,
            'trendingCategories' => $trendingCategories,
            'viralArticles' => $viralArticles,
        ]);
    }
}
