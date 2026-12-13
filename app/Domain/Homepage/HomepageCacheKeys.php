<?php

namespace App\Domain\Homepage;

final class HomepageCacheKeys
{
    public static function settings(HomepageLayoutKey $key): string
    {
        return 'frontend.homepage.settings.v1.'.$key->value;
    }

    public static function normalizedSettings(HomepageLayoutKey $key, ?string $raw): string
    {
        return 'frontend.homepage.settings.normalized.v1.'.$key->value.'.'.hash('sha256', $raw === null ? 'n:' : 's:'.$raw);
    }
}
