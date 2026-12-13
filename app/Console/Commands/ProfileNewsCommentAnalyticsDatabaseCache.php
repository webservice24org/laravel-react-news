<?php

namespace App\Console\Commands;

use App\Services\NewsComments\NewsCommentAnalyticsCache;
use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use App\Services\NewsComments\NewsCommentAnalyticsService;
use Illuminate\Console\Command;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ProfileNewsCommentAnalyticsDatabaseCache extends Command
{
    protected $signature = 'news-comments:profile-database-cache
        {--period=30d : 7d, 30d, or 90d}';

    protected $description =
        'Profile analytics queries separately from database-cache queries.';

    public function handle(
        NewsCommentAnalyticsService $analytics,
        NewsCommentAnalyticsCache $cache
    ): int {
        $period = (string) $this->option('period');

        if (! in_array($period, ['7d', '30d', '90d'], true)) {
            $this->error('Period must be 7d, 30d, or 90d.');

            return self::FAILURE;
        }

        if (! app()->environment('local')) {
            $this->error('Local environment only.');

            return self::FAILURE;
        }

        if (config('database.default') !== 'mysql') {
            $this->error('The default database must be MySQL.');

            return self::FAILURE;
        }

        if (config('database.connections.mysql.database') !== 'bazar_new') {
            $this->error('Unexpected configured database.');

            return self::FAILURE;
        }

        if (config('cache.default') !== 'database') {
            $this->error('The database cache driver is required.');

            return self::FAILURE;
        }

        $cacheConnection = config('cache.stores.database.connection');

        if (
            is_string($cacheConnection)
            && $cacheConnection !== ''
            && $cacheConnection !== 'mysql'
        ) {
            $this->error('Cache must use the verified MySQL connection.');

            return self::FAILURE;
        }

        $connection = DB::connection('mysql');

        if ($connection->transactionLevel() !== 0) {
            $this->error('An active database transaction was detected.');

            return self::FAILURE;
        }

        $actual = $connection->selectOne(
            'SELECT DATABASE() AS database_name'
        );

        if (($actual->database_name ?? null) !== 'bazar_new') {
            $this->error('Unexpected active MySQL database.');

            return self::FAILURE;
        }

        $cacheTable = (string) config(
            'cache.stores.database.table',
            'cache'
        );

        if (! preg_match('/^[A-Za-z0-9_]+$/', $cacheTable)) {
            $this->error('Unexpected cache table configuration.');

            return self::FAILURE;
        }

        $this->info('News Comments Analytics — Database Cache Verification');
        $this->line('Database: bazar_new');
        $this->line('Cache driver: database');
        $this->line('Cache table: '.$cacheTable);
        $this->newLine();

        $recording = false;

        /** @var list<array{sql: string, ms: float}> $queries */
        $queries = [];

        $connection->listen(
            function (QueryExecuted $event) use (&$recording, &$queries): void {
                if (
                    ! $recording
                    || $event->connectionName !== 'mysql'
                ) {
                    return;
                }

                $queries[] = [
                    'sql' => $event->sql,
                    'ms' => (float) $event->time,
                ];
            }
        );

        $filters = NewsCommentAnalyticsFilters::fromValidated([
            'period' => $period,
            'compare' => true,
        ]);

        $alternateFilters = new NewsCommentAnalyticsFilters(
            from: $filters->from,
            to: $filters->to,
            period: $filters->period,
            moderatorId: $filters->moderatorId,
            newsPostId: $filters->newsPostId,
            compare: false,
        );

        /**
         * @return array{
         *     analytics_queries: int,
         *     cache_queries: int,
         *     analytics_sql_ms: float,
         *     cache_sql_ms: float,
         *     elapsed_ms: float,
         *     result: array<string, mixed>
         * }
         */
        $measure = function (NewsCommentAnalyticsFilters $selected) use ($analytics, $cacheTable, &$recording, &$queries): array {
            $queries = [];
            $started = microtime(true);
            $recording = true;

            try {
                $result = $analytics->dashboard($selected);
            } finally {
                $recording = false;
            }

            $elapsed = (microtime(true) - $started) * 1000;

            $analyticsQueries = 0;
            $cacheQueries = 0;
            $analyticsMs = 0.0;
            $cacheMs = 0.0;

            foreach ($queries as $query) {
                $sql = strtolower($query['sql']);

                $isCacheQuery = preg_match(
                    '/(?:^|[^a-z0-9_])`?'
                    .preg_quote(strtolower($cacheTable), '/')
                    .'`?(?:[^a-z0-9_]|$)/',
                    $sql
                ) === 1;

                if ($isCacheQuery) {
                    $cacheQueries++;
                    $cacheMs += $query['ms'];
                } else {
                    $analyticsQueries++;
                    $analyticsMs += $query['ms'];
                }
            }

            return [
                'analytics_queries' => $analyticsQueries,
                'cache_queries' => $cacheQueries,
                'analytics_sql_ms' => round($analyticsMs, 2),
                'cache_sql_ms' => round($cacheMs, 2),
                'elapsed_ms' => round($elapsed, 2),
                'result' => $result,
            ];
        };

        try {
            // Rotates only the analytics generation.
            // Does not clear or truncate the cache table.
            $cache->invalidate();

            $cold = $measure($filters);
            $warm = $measure($filters);

            $alternateCold = $measure($alternateFilters);
            $alternateWarm = $measure($alternateFilters);

            $rows = [
                'Cold (compare=true)' => $cold,
                'Warm (compare=true)' => $warm,
                'Cold (compare=false)' => $alternateCold,
                'Warm (compare=false)' => $alternateWarm,
            ];

            $tableRows = [];

            foreach ($rows as $label => $row) {
                $tableRows[] = [
                    $label,
                    $row['analytics_queries'],
                    $row['cache_queries'],
                    $row['analytics_sql_ms'],
                    $row['cache_sql_ms'],
                    $row['elapsed_ms'],
                ];
            }

            $this->table(
                [
                    'Scenario',
                    'Analytics SQL',
                    'Cache SQL',
                    'Analytics ms',
                    'Cache ms',
                    'Elapsed ms',
                ],
                $tableRows
            );

            $checks = [
                'Cold request executes analytics SQL' => $cold['analytics_queries'] > 0,

                'Warm request skips analytics SQL' => $warm['analytics_queries'] === 0,

                'Warm request uses database cache' => $warm['cache_queries'] > 0,

                'Cold/warm payloads match' => $cold['result'] === $warm['result'],

                'Different filter executes analytics SQL' => $alternateCold['analytics_queries'] > 0,

                'Alternate warm request skips analytics SQL' => $alternateWarm['analytics_queries'] === 0,

                'Alternate warm request uses database cache' => $alternateWarm['cache_queries'] > 0,

                'Alternate cold/warm payloads match' => $alternateCold['result'] === $alternateWarm['result'],

                'Comparison filter changes response' => $cold['result'] !== $alternateCold['result'],
            ];

            $passed = true;

            foreach ($checks as $label => $success) {
                $this->line(
                    ($success ? 'PASS: ' : 'FAIL: ').$label
                );

                if (! $success) {
                    $passed = false;
                }
            }

            if (! $passed) {
                $this->error('Database cache verification failed.');

                return self::FAILURE;
            }

            $this->info('Database cache verification passed.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
