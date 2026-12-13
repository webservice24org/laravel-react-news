<?php

namespace Tests\Feature;

use App\Models\HeaderSetting;
use App\Services\Frontend\HeaderDesignResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendHeaderRenderingTest extends TestCase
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

    private function selectDesign(string $design): void
    {
        HeaderSetting::current()->update([
            'active_design' => $design,
        ]);

        app(HeaderDesignResolver::class)->clearCache();
    }

    public function test_design_one_renders_on_homepage(): void
    {
        $this->selectDesign(HeaderSetting::DESIGN_ONE);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Toggle menu', false);
    }

    public function test_design_two_renders_on_homepage(): void
    {
        $this->selectDesign(HeaderSetting::DESIGN_TWO);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('design-two-mobile-menu', false)
            ->assertSee('Main navigation', false);
    }

    public function test_switching_design_changes_rendered_header(): void
    {
        $this->selectDesign(HeaderSetting::DESIGN_ONE);

        $firstResponse = $this->get(route('home'));

        $firstResponse->assertOk();

        $this->selectDesign(HeaderSetting::DESIGN_TWO);

        $secondResponse = $this->get(route('home'));

        $secondResponse
            ->assertOk()
            ->assertSee('design-two-mobile-menu', false);

        $this->assertNotSame(
            $firstResponse->getContent(),
            $secondResponse->getContent()
        );
    }

    public function test_design_two_renders_bengali_date_location(): void
    {
        $this->selectDesign(HeaderSetting::DESIGN_TWO);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('ঢাকা, বাংলাদেশ');
    }

    public function test_design_two_renders_search_component(): void
    {
        $this->selectDesign(HeaderSetting::DESIGN_TWO);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('search'), false);
    }

    public function test_design_two_renders_home_link(): void
    {
        $this->selectDesign(HeaderSetting::DESIGN_TWO);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('home'), false);
    }

    public function test_repeated_homepage_requests_render_design_two(): void
    {
        $this->selectDesign(HeaderSetting::DESIGN_TWO);

        for ($request = 1; $request <= 3; $request++) {
            $this->get(route('home'))
                ->assertOk()
                ->assertSee('design-two-mobile-menu', false);
        }
    }

    public function test_header_advertisement_is_owned_by_dispatcher(): void
    {
        $dispatcher = file_get_contents(
            resource_path('views/partials/header.blade.php')
        );

        $designOne = file_get_contents(
            resource_path('views/partials/headers/design-1.blade.php')
        );

        $designTwo = file_get_contents(
            resource_path('views/partials/headers/design-2.blade.php')
        );

        $homepage = file_get_contents(
            resource_path('views/frontend/home.blade.php')
        );

        $this->assertIsString($dispatcher);
        $this->assertIsString($designOne);
        $this->assertIsString($designTwo);
        $this->assertIsString($homepage);

        $this->assertSame(
            1,
            substr_count($homepage, 'global_header_bottom')
        );

        $this->assertStringNotContainsString('global_header_bottom', $dispatcher);
        $this->assertStringNotContainsString('global_header_bottom', $designOne);
        $this->assertStringNotContainsString('global_header_bottom', $designTwo);
    }
}
