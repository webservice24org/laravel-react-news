<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\NewsComments\NewsCommentAnalyticsCache;
use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use App\Services\NewsComments\NewsCommentAnalyticsService;
use Illuminate\Console\Command;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ProfileNewsCommentAnalyticsCache extends Command
{
    protected $signature = 'news-comments:profile-cache
        {--period=30d : 7d, 30d, or 90d}';

    protected $description =
        'Verify cold, warm and filter-isolated analytics cache performance';

    public function handle(
        NewsCommentAnalyticsService $analytics,
        NewsCommentAnalyticsCache $cache
    ): int {
        if (! app()->environment('local')) {
            $this->error('Safety stop: APP_ENV must be local.');

            return self::FAILURE;
        }

        $period = (string) $this->option('period');

        if (! in_array($period, ['7d', '30d', '90d'], true)) {
            $this->error('Choose 7d, 30d or 90d.');

            return self::FAILURE;
        }

        if (
            config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'bazar_new'
        ) {
            $this->error('Safety stop: expected development MySQL database bazar_new.');

            return self::FAILURE;
        }

        $cacheDriver = (string) config('cache.default');

        if (in_array($cacheDriver, ['database', 'null'], true)) {
            $this->error(
                'Use a non-database persistent cache store for this benchmark.'
            );

            return self::FAILURE;
        }

        $connection = DB::connection('mysql');

        if ($connection->transactionLevel() !== 0) {
            $this->error('Safety stop: an active transaction exists.');

            return self::FAILURE;
        }

        try {
            $actual = $connection->selectOne(
                'SELECT DATABASE() AS database_name'
            );

            if (($actual->database_name ?? null) !== 'bazar_new') {
                $this->error('Safety stop: unexpected connected database.');

                return self::FAILURE;
            }

            /*
             * Restrict SQL transactions to read-only without opening
             * a Laravel transaction, because the analytics cache
             * intentionally bypasses caching inside transactions.
             */
            $connection->statement(
                'SET SESSION TRANSACTION READ ONLY'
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

            /*
             * Rotate only the analytics cache generation.
             * No Cache::flush() or database changes.
             */
            $cache->invalidate();

            $queries = [];
            $recording = false;

            $connection->listen(
                function (QueryExecuted $event) use (&$queries, &$recording): void {
                    if (
                        ! $recording
                        || $event->connectionName !== 'mysql'
                    ) {
                        return;
                    }

                    $queries[] = (float) $event->time;
                }
            );

            $measure = function (NewsCommentAnalyticsFilters $selectedFilters) use ($analytics, &$queries, &$recording): array {
                $queries = [];
                $started = microtime(true);
                $recording = true;

                try {
                    $result = $analytics->dashboard(
                        $selectedFilters
                    );
                } finally {
                    $recording = false;
                }

                return [
                    'result' => $result,
                    'queries' => count($queries),
                    'sql_ms' => round(array_sum($queries), 2),
                    'elapsed_ms' => round(
                        (microtime(true) - $started) * 1000,
                        2
                    ),
                ];
            };

            $cold = $measure($filters);
            $warm = $measure($filters);

            $alternateCold = $measure($alternateFilters);
            $alternateWarm = $measure($alternateFilters);

            $samePayload = $cold['result'] === $warm['result'];

            $alternateSamePayload =
                $alternateCold['result'] === $alternateWarm['result'];

            $differentComparison =
                ($cold['result']['comparison'] ?? null)
                !== ($alternateCold['result']['comparison'] ?? null);

            $this->info('News Comments Analytics Cache Verification');

            $this->table(
                [
                    'Scenario',
                    'Queries',
                    'SQL ms',
                    'Elapsed ms',
                ],
                [
                    [
                        'Cold (compare=true)',
                        $cold['queries'],
                        $cold['sql_ms'],
                        $cold['elapsed_ms'],
                    ],
                    [
                        'Warm (compare=true)',
                        $warm['queries'],
                        $warm['sql_ms'],
                        $warm['elapsed_ms'],
                    ],
                    [
                        'Cold (compare=false)',
                        $alternateCold['queries'],
                        $alternateCold['sql_ms'],
                        $alternateCold['elapsed_ms'],
                    ],
                    [
                        'Warm (compare=false)',
                        $alternateWarm['queries'],
                        $alternateWarm['sql_ms'],
                        $alternateWarm['elapsed_ms'],
                    ],
                ]
            );

            $checks = [
                'Cold request executes SQL' => $cold['queries'] > 0,

                'Warm request executes zero SQL' => $warm['queries'] === 0,

                'Cold/warm payloads match' => $samePayload,

                'Different filter executes SQL' => $alternateCold['queries'] > 0,

                'Alternate warm request executes zero SQL' => $alternateWarm['queries'] === 0,

                'Alternate cold/warm payloads match' => $alternateSamePayload,

                'Comparison filter changes response' => $differentComparison,
            ];

            foreach ($checks as $label => $passed) {
                $this->line(
                    ($passed ? 'PASS: ' : 'FAIL: ').$label
                );
            }

            if (in_array(false, $checks, true)) {
                $this->error('Cache verification failed.');

                return self::FAILURE;
            }

            $this->info('Cache verification passed.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error(
                'Cache profiling failed: '.$exception->getMessage()
            );

            return self::FAILURE;
        } finally {
            try {
                $connection->statement(
                    'SET SESSION TRANSACTION READ WRITE'
                );
            } catch (Throwable) {
                $connection->disconnect();
            }
        }
    }
}
