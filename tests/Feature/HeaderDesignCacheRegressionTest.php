<?php

namespace Tests\Feature;

use App\Models\HeaderSetting;
use App\Services\Frontend\HeaderDesignResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class HeaderDesignCacheRegressionTest extends TestCase
{
    use RefreshDatabase;

    private HeaderDesignResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = app(HeaderDesignResolver::class);

        $this->resolver->clearCache();
    }

    protected function tearDown(): void
    {
        $this->resolver->clearCache();

        parent::tearDown();
    }

    public function test_default_design_is_resolved(): void
    {
        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $this->resolver->activeDesign()
        );
    }

    public function test_design_is_cached_between_calls(): void
    {
        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $this->resolver->activeDesign()
        );

        HeaderSetting::current()->update([
            'active_design' => HeaderSetting::DESIGN_TWO,
        ]);

        // Direct database updates do not invalidate cache.
        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $this->resolver->activeDesign()
        );
    }

    public function test_clearing_cache_loads_latest_database_value(): void
    {
        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $this->resolver->activeDesign()
        );

        HeaderSetting::current()->update([
            'active_design' => HeaderSetting::DESIGN_TWO,
        ]);

        $this->resolver->clearCache();

        $this->assertSame(
            HeaderSetting::DESIGN_TWO,
            $this->resolver->activeDesign()
        );
    }

    public function test_multiple_resolver_instances_share_cache(): void
    {
        $firstResolver = new HeaderDesignResolver;
        $secondResolver = new HeaderDesignResolver;

        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $firstResolver->activeDesign()
        );

        HeaderSetting::current()->update([
            'active_design' => HeaderSetting::DESIGN_TWO,
        ]);

        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $secondResolver->activeDesign()
        );

        $secondResolver->clearCache();

        $this->assertSame(
            HeaderSetting::DESIGN_TWO,
            $firstResolver->activeDesign()
        );
    }

    public function test_invalid_database_value_falls_back_to_design_one(): void
    {
        HeaderSetting::current()->update([
            'active_design' => 'unknown-design',
        ]);

        $this->resolver->clearCache();

        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $this->resolver->activeDesign()
        );

        $this->assertSame(
            'partials.headers.design-1',
            $this->resolver->view()
        );
    }

    public function test_missing_design_two_view_falls_back_to_design_one(): void
    {
        HeaderSetting::current()->update([
            'active_design' => HeaderSetting::DESIGN_TWO,
        ]);

        $this->resolver->clearCache();

        View::shouldReceive('exists')
            ->once()
            ->with('partials.headers.design-2')
            ->andReturn(false);

        $this->assertSame(
            'partials.headers.design-1',
            $this->resolver->view()
        );
    }

    public function test_available_design_two_view_is_selected(): void
    {
        HeaderSetting::current()->update([
            'active_design' => HeaderSetting::DESIGN_TWO,
        ]);

        $this->resolver->clearCache();

        $this->assertSame(
            'partials.headers.design-2',
            $this->resolver->view()
        );
    }

    public function test_repeated_resolver_calls_return_consistent_design(): void
    {
        HeaderSetting::current()->update([
            'active_design' => HeaderSetting::DESIGN_TWO,
        ]);

        $this->resolver->clearCache();

        for ($request = 1; $request <= 10; $request++) {
            $this->assertSame(
                HeaderSetting::DESIGN_TWO,
                $this->resolver->activeDesign()
            );

            $this->assertSame(
                'partials.headers.design-2',
                $this->resolver->view()
            );
        }
    }

    public function test_cache_forget_removes_active_design_entry(): void
    {
        $this->resolver->activeDesign();

        $this->assertTrue(
            Cache::has('frontend.header.active_design')
        );

        $this->resolver->clearCache();

        $this->assertFalse(
            Cache::has('frontend.header.active_design')
        );
    }

    public function test_frontend_requests_keep_selected_design(): void
    {
        HeaderSetting::current()->update([
            'active_design' => HeaderSetting::DESIGN_TWO,
        ]);

        $this->resolver->clearCache();

        for ($request = 1; $request <= 3; $request++) {
            $response = $this->get(route('home'));

            $response->assertOk();

            $this->assertSame(
                HeaderSetting::DESIGN_TWO,
                $this->resolver->activeDesign()
            );
        }
    }
}
