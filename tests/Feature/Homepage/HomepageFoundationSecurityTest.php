<?php

namespace Tests\Feature\Homepage;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Services\Frontend\HomepageLayoutConfiguration;
use App\Services\Frontend\HomepageLayoutResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use InvalidArgumentException;
use Tests\TestCase;

class HomepageFoundationSecurityTest extends TestCase
{
    public function test_successful_outer_commit_invalidates_only_selected_layout(): void
    {
        $this->assertSame(0, DB::transactionLevel());
        $this->assertSame('array', config('cache.default'));
        $service = app(HomepageLayoutConfiguration::class);
        $classic = HomepageLayoutKey::ClassicNews;
        $magazine = HomepageLayoutKey::MagazineEdition;
        $before = DB::table('homepage_layouts')->where('key', $classic->value)->first();
        $other = $service->resolve($magazine);
        $this->assertNotNull($before);
        $classicKey = $service->cacheKey($classic);
        $magazineKey = $service->cacheKey($magazine);
        Cache::put($classicKey, 'classic', 60);
        Cache::put($magazineKey, 'magazine', 60);
        try {
            DB::beginTransaction();
            $service->replace($classic, ['show_lead' => false]);
            $this->assertSame('classic', Cache::get($classicKey));
            DB::commit();
            $this->assertNull(Cache::get($classicKey));
            $this->assertSame('magazine', Cache::get($magazineKey));
            $this->assertFalse($service->resolve($classic)['show_lead']);
            $this->assertSame($other, $service->resolve($magazine));
        } finally {
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            DB::table('homepage_layouts')->where('id', $before->id)->update([
                'settings' => $before->settings,
                'updated_at' => $before->updated_at,
            ]);
            Cache::forget($classicKey);
            Cache::forget($magazineKey);
        }
    }

    public function test_invalid_configuration_does_not_write_or_invalidate(): void
    {
        $service = app(HomepageLayoutConfiguration::class);
        $key = HomepageLayoutKey::ClassicNews;
        $before = DB::table('homepage_layouts')->where('key', $key->value)->first();
        Cache::put($service->cacheKey($key), 'sentinel', 60);
        DB::beginTransaction();
        try {
            foreach ([['show_lead' => 1], ['show_lead' => null], ['view' => 'unsafe'], ['show_edition_selector' => true]] as $input) {
                try {
                    $service->replace($key, $input);
                    $this->fail('Invalid configuration accepted.');
                } catch (InvalidArgumentException) {
                    $this->assertEquals($before, DB::table('homepage_layouts')->where('key', $key->value)->first());
                    $this->assertSame('sentinel', Cache::get($service->cacheKey($key)));
                }
            }
        } finally {
            DB::rollBack();
            Cache::forget($service->cacheKey($key));
        }
    }

    public function test_path_like_database_key_never_reaches_view_lookup(): void
    {
        DB::beginTransaction();
        try {
            $id = DB::table('homepage_layouts')->where('key', 'magazine-edition')->value('id');
            DB::table('homepage_layouts')->where('id', $id)->update(['key' => '../unsafe', 'status' => 'ready']);
            DB::table('homepage_settings')->where('id', 1)->update(['active_layout_id' => $id]);
            View::shouldReceive('exists')->never();
            $this->assertSame(HomepageLayoutKey::ClassicNews, app(HomepageLayoutResolver::class)->resolve()->key);
        } finally {
            DB::rollBack();
        }
    }

    public function test_classic_view_remains_available(): void
    {
        $this->assertTrue(View::exists('frontend.home'));
        $this->assertSame('frontend.home', app(HomepageLayoutResolver::class)->resolve()->view);
    }
}
