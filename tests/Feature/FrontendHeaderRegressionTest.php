<?php

namespace Tests\Feature;

use App\Models\HeaderSetting;
use App\Services\Frontend\HeaderDesignResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendHeaderRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(HeaderDesignResolver::class)->clearCache();
    }

    protected function tearDown(): void
    {
        app(HeaderDesignResolver::class)->clearCache();

        parent::tearDown();
    }

    public function test_design_one_is_selected_by_default(): void
    {
        $resolver = app(HeaderDesignResolver::class);

        $this->assertSame(
            'partials.headers.design-1',
            $resolver->view()
        );
    }

    public function test_design_two_is_selected_when_enabled(): void
    {
        HeaderSetting::current()->update([
            'active_design' => HeaderSetting::DESIGN_TWO,
        ]);

        $resolver = app(HeaderDesignResolver::class);

        $this->assertSame(
            'partials.headers.design-2',
            $resolver->view()
        );
    }

    public function test_unknown_design_falls_back_safely(): void
    {
        HeaderSetting::current()->update([
            'active_design' => 'invalid-design',
        ]);

        $resolver = app(HeaderDesignResolver::class);

        $this->assertSame(
            'partials.headers.design-1',
            $resolver->view()
        );
    }

    public function test_header_design_views_exist(): void
    {
        $this->assertTrue(view()->exists(
            'partials.headers.design-1'
        ));

        $this->assertTrue(view()->exists(
            'partials.headers.design-2'
        ));
    }

    public function test_header_dispatcher_uses_resolver(): void
    {
        $source = file_get_contents(
            resource_path('views/partials/header.blade.php')
        );

        $this->assertIsString($source);

        $this->assertStringContainsString(
            'HeaderDesignResolver',
            $source
        );
    }

    public function test_design_two_has_mobile_navigation_controls(): void
    {
        $source = file_get_contents(
            resource_path('views/partials/headers/design-2.blade.php')
        );

        $this->assertIsString($source);

        $this->assertStringContainsString(
            'design-two-mobile-menu',
            $source
        );

        $this->assertStringContainsString(
            'aria-expanded',
            $source
        );

        $this->assertStringContainsString(
            'aria-controls',
            $source
        );
    }

    public function test_design_two_uses_shared_header_components(): void
    {
        $source = file_get_contents(
            resource_path('views/partials/headers/design-2.blade.php')
        );

        $this->assertIsString($source);

        $this->assertStringContainsString(
            'partials.desktop-menu-item',
            $source
        );

        $this->assertStringContainsString(
            'partials.mobile-menu-item',
            $source
        );

        $this->assertStringContainsString(
            'frontend.components.search-dropdown',
            $source
        );

        $this->assertStringContainsString(
            'DateHelper::displayDate',
            $source
        );
    }

    public function test_search_component_has_accessible_toggle(): void
    {
        $source = file_get_contents(
            resource_path('views/frontend/components/search-dropdown.blade.php')
        );

        $this->assertIsString($source);

        $this->assertStringContainsString(
            'aria-expanded',
            $source
        );

        $this->assertStringContainsString(
            'aria-controls',
            $source
        );
    }
}
