<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use App\Services\NewsComments\NewsCommentAnalyticsService;
use Illuminate\Console\Command;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ProfileNewsCommentAnalytics extends Command
{
    protected $signature = 'news-comments:profile-analytics {--period=30d : 7d, 30d, or 90d}';

    protected $description = 'Read-only baseline of news comment analytics SQL queries';

    public function handle(NewsCommentAnalyticsService $analytics): int
    {
        if (! app()->environment('local')) {
            $this->error('Profiling is restricted to APP_ENV=local.');

            return self::FAILURE;
        }

        $period = (string) $this->option('period');
        if (! in_array($period, ['7d', '30d', '90d'], true)) {
            $this->error('Choose --period=7d, 30d, or 90d.');

            return self::FAILURE;
        }

        if (config('database.default') !== 'mysql') {
            $this->error('Expected MySQL connection.');

            return self::FAILURE;
        }

        $connection = DB::connection('mysql');
        $configuredDatabase = (string) config('database.connections.mysql.database');
        if ($configuredDatabase !== 'bazar_new') {
            $this->error('Safety stop: expected the development database bazar_new.');

            return self::FAILURE;
        }

        try {
            $actual = $connection->selectOne('SELECT DATABASE() AS database_name');
            if (($actual->database_name ?? null) !== 'bazar_new') {
                $this->error('Safety stop: unexpected connected database.');

                return self::FAILURE;
            }

            // No SQL writes are issued. This session also rejects writes at the DB level.
            $connection->statement('SET SESSION TRANSACTION READ ONLY');
            $connection->beginTransaction();

            $queries = [];
            $recording = true;
            DB::connection('mysql')->listen(function (QueryExecuted $event) use (&$queries, &$recording): void {
                if (! $recording || $event->connectionName !== 'mysql') {
                    return;
                }
                $queries[] = ['ms' => (float) $event->time, 'sql' => $event->sql];
            });

            $started = microtime(true);
            $result = $analytics->dashboard(
                NewsCommentAnalyticsFilters::fromValidated(['period' => $period, 'compare' => true])
            );
            $elapsedMs = round((microtime(true) - $started) * 1000, 2);
            $recording = false;

            $connection->rollBack();
            $connection->statement('SET SESSION TRANSACTION READ WRITE');

            $totalSqlMs = round(array_sum(array_column($queries, 'ms')), 2);
            usort($queries, static fn (array $a, array $b): int => $b['ms'] <=> $a['ms']);

            $this->info('Analytics query baseline (read-only)');
            $this->table(['Metric', 'Value'], [
                ['Database', 'bazar_new'],
                ['Period', $period],
                ['Query count', count($queries)],
                ['SQL execution total (ms)', $totalSqlMs],
                ['Dashboard elapsed (ms)', $elapsedMs],
                ['Submission days', count($result['submission_trend'] ?? [])],
                ['Moderation days', count($result['moderation_trend'] ?? [])],
            ]);

            $this->line('Slowest SQL statements (placeholders retained; no personal data printed):');
            foreach (array_slice($queries, 0, 10) as $index => $query) {
                $this->line(sprintf('%d. %.2f ms | %s', $index + 1, $query['ms'], preg_replace('/\s+/', ' ', $query['sql']) ?? $query['sql']));
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
            try {
                $connection->statement('SET SESSION TRANSACTION READ WRITE');
            } catch (Throwable) {
                // The connection may have failed; do not hide the original error.
            }
            $this->error('Profiling failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
