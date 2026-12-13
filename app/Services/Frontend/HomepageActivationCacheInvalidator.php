<?php

namespace App\Services\Frontend;

use App\Domain\Homepage\HomepageCacheKeys;
use App\Domain\Homepage\HomepageLayoutKey;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

final class HomepageActivationCacheInvalidator
{
    public static function afterCommit(): void
    {
        DB::afterCommit(static function (): void {
            foreach (HomepageLayoutKey::cases() as $key) {
                try {
                    Cache::forget(HomepageCacheKeys::settings($key));
                } catch (Throwable $exception) {
                    // Selection and audit history have already committed. Do not report them as rolled back.
                    report($exception);
                }
            }
        });
    }
}
