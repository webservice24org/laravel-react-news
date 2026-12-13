<?php

namespace Tests\Feature\Homepage;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Services\Frontend\HomepageLayoutConfiguration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomepageLayoutConfigurationTest extends TestCase
{
    public function test_isolated_settings_and_rollback(): void
    {
        $service = app(HomepageLayoutConfiguration::class);
        $classic = HomepageLayoutKey::ClassicNews;
        $magazine = HomepageLayoutKey::MagazineEdition;
        $simpleMagazine = HomepageLayoutKey::SimpleMagazine;
        $before = $service->resolve($classic);
        $other = $service->resolve($magazine);
        $simpleOther = $service->resolve($simpleMagazine);
        $this->assertNotSame($service->cacheKey($classic), $service->cacheKey($magazine));
        $this->assertNotSame($service->cacheKey($magazine), $service->cacheKey($simpleMagazine));
        Cache::put($service->cacheKey($classic), 'sentinel', 60);
        DB::beginTransaction();
        try {
            $service->replace($classic, ['show_lead' => ! $before['show_lead']]);
            $this->assertSame(! $before['show_lead'], $service->resolve($classic)['show_lead']);
            $this->assertSame($other, $service->resolve($magazine));
            $this->assertSame($simpleOther, $service->resolve($simpleMagazine));
            $this->assertSame('sentinel', Cache::get($service->cacheKey($classic)));
        } finally {
            DB::rollBack();
        }
        $this->assertSame($before, $service->resolve($classic));
        $this->assertSame('sentinel', Cache::get($service->cacheKey($classic)));
        Cache::forget($service->cacheKey($classic));
    }
}
