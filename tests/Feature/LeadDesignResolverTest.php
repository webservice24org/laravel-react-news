<?php

namespace Tests\Feature;

use App\Models\LeadDesignSetting;
use App\Services\Frontend\LeadDesignResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadDesignResolverTest extends TestCase
{
    use RefreshDatabase;

    private LeadDesignResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = app(LeadDesignResolver::class);
        $this->resolver->clearCache();
    }

    protected function tearDown(): void
    {
        $this->resolver->clearCache();

        parent::tearDown();
    }

    public function test_default_design_is_design_one(): void
    {
        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            $this->resolver->activeDesign()
        );
    }

    public function test_design_one_view_exists(): void
    {
        $this->assertSame(
            'frontend.components.lead.designs.design-1',
            $this->resolver->view()
        );
    }

    public function test_design_two_view_exists_and_resolves(): void
    {
        LeadDesignSetting::current()->update([
            'active_design' => LeadDesignSetting::DESIGN_TWO,
        ]);

        $this->resolver->clearCache();

        $this->assertSame(
            'frontend.components.lead.designs.design-2',
            $this->resolver->view()
        );

        $this->assertTrue(
            view()->exists($this->resolver->view())
        );
    }

    public function test_invalid_design_falls_back_safely(): void
    {
        LeadDesignSetting::current()->update([
            'active_design' => 'unknown-design',
        ]);

        $this->resolver->clearCache();

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            $this->resolver->activeDesign()
        );
    }

    public function test_design_selection_is_cached(): void
    {
        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            $this->resolver->activeDesign()
        );

        LeadDesignSetting::current()->update([
            'active_design' => LeadDesignSetting::DESIGN_TWO,
        ]);

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            $this->resolver->activeDesign()
        );
    }

    public function test_clearing_cache_loads_updated_design(): void
    {
        $this->resolver->activeDesign();

        LeadDesignSetting::current()->update([
            'active_design' => LeadDesignSetting::DESIGN_TWO,
        ]);

        $this->resolver->clearCache();

        $this->assertSame(
            LeadDesignSetting::DESIGN_TWO,
            $this->resolver->activeDesign()
        );
    }

    public function test_repeated_reads_do_not_create_extra_settings(): void
    {
        $this->resolver->activeDesign();

        $this->resolver->clearCache();

        $this->resolver->activeDesign();

        $this->assertDatabaseCount(
            'lead_design_settings',
            1
        );
    }

    public function test_both_design_templates_exist(): void
    {
        $this->assertTrue(
            view()->exists(
                'frontend.components.lead.designs.design-1'
            )
        );

        $this->assertTrue(
            view()->exists(
                'frontend.components.lead.designs.design-2'
            )
        );
    }
}
