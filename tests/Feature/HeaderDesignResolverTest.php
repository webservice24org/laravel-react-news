<?php

namespace Tests\Feature;

use App\Models\HeaderSetting;
use App\Services\Frontend\HeaderDesignResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class HeaderDesignResolverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('frontend.header.active_design');
    }

    public function test_design_one_is_the_default(): void
    {
        $resolver = app(HeaderDesignResolver::class);

        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $resolver->activeDesign()
        );
    }

    public function test_design_two_can_be_resolved(): void
    {
        HeaderSetting::current()->update([
            'active_design' => HeaderSetting::DESIGN_TWO,
        ]);

        $resolver = app(HeaderDesignResolver::class);

        $this->assertSame(
            HeaderSetting::DESIGN_TWO,
            $resolver->activeDesign()
        );

        $this->assertSame(
            'partials.headers.design-2',
            $resolver->view()
        );
    }

    public function test_unknown_design_falls_back_to_design_one(): void
    {
        HeaderSetting::current()->update([
            'active_design' => 'unknown-design',
        ]);

        $resolver = app(HeaderDesignResolver::class);

        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $resolver->activeDesign()
        );
    }

    public function test_cache_can_be_cleared_after_update(): void
    {
        $resolver = app(HeaderDesignResolver::class);

        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $resolver->activeDesign()
        );

        HeaderSetting::current()->update([
            'active_design' => HeaderSetting::DESIGN_TWO,
        ]);

        // Cached design remains unchanged.
        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $resolver->activeDesign()
        );

        $resolver->clearCache();

        $this->assertSame(
            HeaderSetting::DESIGN_TWO,
            $resolver->activeDesign()
        );
    }
}
