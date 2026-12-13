<?php

namespace App\Services\NewsComments;

use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsCommentAnalyticsExportService
{
    public function __construct(
        private readonly NewsCommentAnalyticsService $analytics
    ) {}

    public function download(
        NewsCommentAnalyticsFilters $filters,
        string $report
    ): StreamedResponse {
        $filename = sprintf(
            'news-comments-%s-%s-to-%s-%s.csv',
            $report,
            $filters->from->format('Ymd'),
            $filters->to->format('Ymd'),
            now()->format('His')
        );

        return response()->streamDownload(
            function () use ($filters, $report): void {
                $output = fopen('php://output', 'wb');

                if ($output === false) {
                    throw new \RuntimeException(
                        'Unable to open CSV output stream.'
                    );
                }

                try {
                    // UTF-8 BOM for Bengali Excel compatibility.
                    fwrite($output, "\xEF\xBB\xBF");

                    $analytics = $this->analytics->dashboard($filters);

                    [$headers, $rows] = $this->reportData(
                        $analytics,
                        $report
                    );

                    fputcsv($output, $headers);

                    foreach ($rows as $row) {
                        fputcsv(
                            $output,
                            array_map(
                                fn ($value): string => $this->cell($value),
                                $row
                            )
                        );
                    }
                } finally {
                    fclose($output);
                }
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $analytics
     * @return array{
     *     0: list<string>,
     *     1: list<list<mixed>>
     * }
     */
    private function reportData(
        array $analytics,
        string $report
    ): array {
        return match ($report) {
            'summary' => $this->summary($analytics),
            'submissions' => $this->trend(
                $analytics['submission_trend'] ?? []
            ),
            'moderations' => $this->trend(
                $analytics['moderation_trend'] ?? []
            ),
            'moderators' => $this->moderators($analytics),
            'articles' => $this->articles($analytics),
            'comparison' => $this->comparison($analytics),
            default => throw new \InvalidArgumentException(
                'Unsupported analytics export report.'
            ),
        };
    }

    /**
     * @param  array<string, mixed>  $analytics
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function summary(array $analytics): array
    {
        $statistics = $analytics['statistics'] ?? [];
        $pending = $analytics['pending_queue'] ?? [];

        return [
            ['মেট্রিক', 'সংখ্যা'],
            [
                ['মোট মন্তব্য', $statistics['total'] ?? 0],
                ['অপেক্ষমাণ', $statistics['pending'] ?? 0],
                ['অনুমোদিত', $statistics['approved'] ?? 0],
                ['প্রত্যাখ্যাত', $statistics['rejected'] ?? 0],
                ['লুকানো', $statistics['hidden'] ?? 0],
                [
                    '২৪ ঘণ্টার বেশি অপেক্ষমাণ',
                    $pending['older_than_24_hours'] ?? 0,
                ],
                [
                    'সবচেয়ে পুরোনো অপেক্ষমাণ মন্তব্য',
                    $pending['oldest_created_at'] ?? '',
                ],
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $data
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function trend(array $data): array
    {
        return [
            ['তারিখ', 'সংখ্যা'],
            array_map(
                static fn (array $row): array => [
                    $row['date'] ?? '',
                    $row['count'] ?? 0,
                ],
                $data
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $analytics
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function moderators(array $analytics): array
    {
        return [
            ['মডারেটর আইডি', 'মডারেটর', 'মোট কার্যক্রম'],
            array_map(
                static fn (array $row): array => [
                    $row['moderator_id'] ?? '',
                    $row['moderator_name'] ?? '',
                    $row['total_actions'] ?? 0,
                ],
                $analytics['moderator_activity'] ?? []
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $analytics
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function articles(array $analytics): array
    {
        return [
            ['সংবাদ আইডি', 'সংবাদের শিরোনাম', 'স্লাগ', 'মোট মন্তব্য'],
            array_map(
                static fn (array $row): array => [
                    $row['news_post_id'] ?? '',
                    $row['title'] ?? '',
                    $row['slug'] ?? '',
                    $row['total_comments'] ?? 0,
                ],
                $analytics['article_rankings'] ?? []
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $analytics
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function comparison(array $analytics): array
    {
        $comparison = $analytics['comparison'] ?? null;

        if (! is_array($comparison)) {
            return [
                ['মেট্রিক', 'বর্তমান', 'পূর্ববর্তী', 'পরিবর্তন', 'পরিবর্তন (%)'],
                [],
            ];
        }

        $rows = [];

        foreach ([
            'submissions' => 'নতুন মন্তব্য',
            'moderations' => 'মডারেশন কার্যক্রম',
        ] as $key => $label) {
            $metric = $comparison[$key] ?? [];

            $rows[] = [
                $label,
                $metric['current'] ?? 0,
                $metric['previous'] ?? 0,
                $metric['change'] ?? 0,
                $metric['change_percent'] ?? '',
            ];
        }

        return [
            ['মেট্রিক', 'বর্তমান', 'পূর্ববর্তী', 'পরিবর্তন', 'পরিবর্তন (%)'],
            $rows,
        ];
    }

    private function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (! is_scalar($value)) {
            return '';
        }

        // Trusted numeric values should remain unchanged.
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $text = (string) $value;

        // Preserve safe negative numeric strings.
        if (
            preg_match(
                '/^-(?:\d+(?:\.\d+)?|\.\d+)$/D',
                $text
            ) === 1
        ) {
            return $text;
        }

        // Protect against spreadsheet formula injection.
        if (
            preg_match('/^[\x00-\x20]*[=+@]/', $text) === 1
            || preg_match('/^[\x00-\x20]*-(?!\d+(?:\.\d+)?$|\.\d+$)/D', $text) === 1
            || preg_match('/^[\t\r\n]/', $text) === 1
        ) {
            return "'".$text;
        }

        return $text;
    }
}
