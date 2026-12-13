<?php

namespace App\Services\NewsComments;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NewsCommentAnalyticsCache
{
    private const TTL_SECONDS = 60;

    private const GENERATION_KEY = 'news_comments:analytics:generation';

    /**
     * @param  callable(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    public function remember(
        NewsCommentAnalyticsFilters $filters,
        callable $callback
    ): array {
        if (DB::transactionLevel() > 0) {
            return $callback();
        }

        $generation = $this->generation();
        $key = $this->key($filters, $generation);

        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $result = $callback();

        if ($generation !== $this->generation()) {
            // A mutation committed during calculation.
            // Return a fresh result without caching it.
            return $callback();
        }

        Cache::put($key, $result, self::TTL_SECONDS);

        return $result;
    }

    public function invalidate(): void
    {
        Cache::forever(
            self::GENERATION_KEY,
            (string) Str::uuid()
        );
    }

    public function invalidateAfterCommit(): void
    {
        if (DB::transactionLevel() > 0) {
            DB::afterCommit(function (): void {
                $this->invalidate();
            });

            return;
        }

        $this->invalidate();
    }

    private function generation(): string
    {
        $generation = Cache::get(self::GENERATION_KEY);

        if (is_string($generation) && $generation !== '') {
            return $generation;
        }

        $candidate = (string) Str::uuid();

        Cache::add(
            self::GENERATION_KEY,
            $candidate
        );

        return (string) Cache::get(
            self::GENERATION_KEY,
            $candidate
        );
    }

    private function key(
        NewsCommentAnalyticsFilters $filters,
        string $generation
    ): string {
        $payload = [
            'from' => $filters->from->toIso8601String(),
            'to' => $filters->to->toIso8601String(),
            'news_post_id' => $filters->newsPostId,
            'moderator_id' => $filters->moderatorId,
            'compare' => $filters->compare,
        ];

        return sprintf(
            'news_comments:analytics:%s:%s',
            $generation,
            hash(
                'sha256',
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );
    }
}
