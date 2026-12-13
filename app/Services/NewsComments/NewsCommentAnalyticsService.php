<?php

namespace App\Services\NewsComments;

use App\Models\NewsComment;
use App\Models\NewsCommentModerationAudit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NewsCommentAnalyticsService
{
    public function __construct(
        private readonly NewsCommentAnalyticsCache $analyticsCache
    ) {}

    /**
     * @return array<string, mixed>
     */
    private function buildDashboard(
        NewsCommentAnalyticsFilters|int $filters = 30
    ): array {
        if (is_int($filters)) {
            $filters = NewsCommentAnalyticsFilters::fromValidated([
                'days' => max(1, min($filters, 90)),
            ]);
        }

        // Calculate trends once and reuse their totals.
        $submissionTrend = $this->submissionTrend(
            $filters,
            $filters->from,
            $filters->to
        );

        $moderationTrend = $this->moderationTrend(
            $filters,
            $filters->from,
            $filters->to
        );

        $current = [
            'submissions' => array_sum(
                array_column($submissionTrend, 'count')
            ),
            'moderations' => array_sum(
                array_column($moderationTrend, 'count')
            ),
        ];

        $comparison = null;

        if ($filters->compare) {
            $previousTo = $filters->from
                ->subDay()
                ->endOfDay();

            $previousFrom = $previousTo
                ->startOfDay()
                ->subDays($filters->days() - 1);

            // Previous-period counts still require separate queries.
            $previous = $this->periodMetrics(
                $filters,
                $previousFrom,
                $previousTo
            );

            $comparison = [
                'period' => [
                    'from' => $previousFrom->toDateString(),
                    'to' => $previousTo->toDateString(),
                ],
                'submissions' => $this->comparisonValue(
                    $current['submissions'],
                    $previous['submissions']
                ),
                'moderations' => $this->comparisonValue(
                    $current['moderations'],
                    $previous['moderations']
                ),
            ];
        }

        return [
            'period' => [
                'days' => $filters->days(),
                'from' => $filters->from->toDateString(),
                'to' => $filters->to->toDateString(),
            ],
            'statistics' => $this->statistics($filters),
            'submission_trend' => $submissionTrend,
            'moderation_trend' => $moderationTrend,
            'moderator_activity' => $this->moderatorActivity($filters),
            'pending_queue' => $this->pendingQueue($filters),
            'article_rankings' => $this->articleRankings($filters),
            'comparison' => $comparison,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(
        NewsCommentAnalyticsFilters|int $filters = 30
    ): array {
        if (is_int($filters)) {
            $filters = NewsCommentAnalyticsFilters::fromValidated([
                'days' => max(1, min($filters, 90)),
            ]);
        }

        return $this->analyticsCache->remember(
            $filters,
            fn (): array => $this->buildDashboard($filters)
        );
    }

    /**
     * @return Builder<NewsComment>
     */
    private function commentsQuery(
        NewsCommentAnalyticsFilters $filters
    ): Builder {
        return NewsComment::query()
            ->when(
                $filters->newsPostId !== null,
                fn (Builder $query) => $query->where(
                    'news_post_id',
                    $filters->newsPostId
                )
            );
    }

    /**
     * @return Builder<NewsCommentModerationAudit>
     */
    private function auditsQuery(
        NewsCommentAnalyticsFilters $filters
    ): Builder {
        return NewsCommentModerationAudit::query()
            ->when(
                $filters->moderatorId !== null,
                fn (Builder $query) => $query->where(
                    'moderator_id',
                    $filters->moderatorId
                )
            )
            ->when(
                $filters->newsPostId !== null,
                fn (Builder $query) => $query->whereHas(
                    'comment',
                    fn (Builder $commentQuery) => $commentQuery
                        ->where('news_post_id', $filters->newsPostId)
                )
            );
    }

    /**
     * Lifetime status counts.
     *
     * @return array<string, int>
     */
    private function statistics(
        NewsCommentAnalyticsFilters $filters
    ): array {
        $counts = $this->commentsQuery($filters)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending',
                [NewsComment::PENDING]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS approved',
                [NewsComment::APPROVED]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS rejected',
                [NewsComment::REJECTED]
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS hidden',
                [NewsComment::HIDDEN]
            )
            ->first();

        return [
            'total' => (int) ($counts->total ?? 0),
            'pending' => (int) ($counts->pending ?? 0),
            'approved' => (int) ($counts->approved ?? 0),
            'rejected' => (int) ($counts->rejected ?? 0),
            'hidden' => (int) ($counts->hidden ?? 0),
        ];
    }

    /**
     * @return array{date: string, count: int}[]
     */
    private function submissionTrend(
        NewsCommentAnalyticsFilters $filters,
        CarbonImmutable $from,
        CarbonImmutable $to
    ): array {
        $rows = $this->commentsQuery($filters)
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        return $this->fillDays($rows, $from, $to);
    }

    /**
     * @return array{date: string, count: int}[]
     */
    private function moderationTrend(
        NewsCommentAnalyticsFilters $filters,
        CarbonImmutable $from,
        CarbonImmutable $to
    ): array {
        $rows = $this->auditsQuery($filters)
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        return $this->fillDays($rows, $from, $to);
    }

    /**
     * @param  Collection<int|string, mixed>  $rows
     * @return array<int, array{date: string, count: int}>
     */
    private function fillDays(
        Collection $rows,
        CarbonImmutable $from,
        CarbonImmutable $to
    ): array {
        $result = [];

        for (
            $day = $from->startOfDay();
            $day->lte($to);
            $day = $day->addDay()
        ) {
            $date = $day->toDateString();
            $row = $rows->get($date);

            $result[] = [
                'date' => $date,
                'count' => (int) ($row->total ?? 0),
            ];
        }

        return $result;
    }

    /**
     * Previous-period metrics for comparison.
     *
     * @return array<string, int>
     */
    private function periodMetrics(
        NewsCommentAnalyticsFilters $filters,
        CarbonImmutable $from,
        CarbonImmutable $to
    ): array {
        return [
            'submissions' => $this->commentsQuery($filters)
                ->whereBetween('created_at', [$from, $to])
                ->count(),

            'moderations' => $this->auditsQuery($filters)
                ->whereBetween('created_at', [$from, $to])
                ->count(),
        ];
    }

    /**
     * @return array<string, int|float|null>
     */
    private function comparisonValue(
        int $current,
        int $previous
    ): array {
        $change = $current - $previous;

        return [
            'current' => $current,
            'previous' => $previous,
            'change' => $change,
            'change_percent' => $previous > 0
                ? round(($change / $previous) * 100, 2)
                : null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function moderatorActivity(
        NewsCommentAnalyticsFilters $filters
    ): array {
        return $this->auditsQuery($filters)
            ->with('moderator:id,name')
            ->select('moderator_id')
            ->selectRaw('COUNT(*) AS total_actions')
            ->whereNotNull('moderator_id')
            ->whereBetween('created_at', [
                $filters->from,
                $filters->to,
            ])
            ->groupBy('moderator_id')
            ->orderByDesc('total_actions')
            ->limit(10)
            ->get()
            ->map(
                fn ($row): array => [
                    'moderator_id' => (int) $row->moderator_id,
                    'moderator_name' => $row->moderator->name ?? 'অজানা',
                    'total_actions' => (int) $row->getAttribute('total_actions'),
                ]
            )
            ->all();
    }

    /**
     * Current pending queue, not date-filtered.
     *
     * @return array<string, mixed>
     */
    private function pendingQueue(
        NewsCommentAnalyticsFilters $filters
    ): array {
        $query = $this->commentsQuery($filters)
            ->where('status', NewsComment::PENDING);

        $oldestCreatedAt = (clone $query)
            ->orderBy('created_at')
            ->value('created_at');

        return [
            'older_than_24_hours' => (clone $query)
                ->where('created_at', '<', now()->subDay())
                ->count(),
            'oldest_created_at' => $oldestCreatedAt !== null
                ? CarbonImmutable::parse(
                    (string) $oldestCreatedAt
                )->toIso8601String()
                : null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function articleRankings(
        NewsCommentAnalyticsFilters $filters
    ): array {
        return $this->commentsQuery($filters)
            ->with('newsPost:id,news_title,slug')
            ->select('news_post_id')
            ->selectRaw('COUNT(*) AS total_comments')
            ->whereBetween('created_at', [
                $filters->from,
                $filters->to,
            ])
            ->groupBy('news_post_id')
            ->orderByDesc('total_comments')
            ->limit(10)
            ->get()
            ->map(
                fn ($row): array => [
                    'news_post_id' => (int) $row->news_post_id,
                    'title' => $row->newsPost->news_title ?? 'অজানা সংবাদ',
                    'slug' => $row->newsPost->slug ?? null,
                    'total_comments' => (int) $row->getAttribute('total_comments'),
                ]
            )
            ->all();
    }
}
