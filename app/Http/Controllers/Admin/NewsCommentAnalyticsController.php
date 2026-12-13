<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NewsCommentAnalyticsRequest;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use App\Services\NewsComments\NewsCommentAnalyticsService;
use Inertia\Inertia;
use Inertia\Response;

class NewsCommentAnalyticsController extends Controller
{
    public function index(
        NewsCommentAnalyticsRequest $request,
        NewsCommentAnalyticsService $analytics
    ): Response {
        $filters = NewsCommentAnalyticsFilters::fromValidated(
            $request->validated()
        );

        $moderators = User::query()
            ->role('Admin')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn ($user): array => [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
            ])
            ->values()
            ->all();

        $articles = NewsPost::query()
            ->orderByDesc('id')
            ->limit(200)
            ->get(['id', 'news_title'])
            ->map(static fn ($post): array => [
                'id' => (int) $post->id,
                'title' => (string) $post->news_title,
            ])
            ->values()
            ->all();

        return Inertia::render(
            'Admin/NewsComments/Analytics',
            [
                'analytics' => $analytics->dashboard($filters),

                'filters' => $filters->toArray(),

                'filterOptions' => [
                    'moderators' => $moderators,
                    'articles' => $articles,
                ],
            ]
        );
    }
}
