<?php

namespace Tests\Feature;

use App\Models\HeaderSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        HeaderSetting::query()->delete();
    }

    public function test_default_header_design_is_design_one(): void
    {
        $setting = HeaderSetting::current();

        $this->assertSame(
            HeaderSetting::DESIGN_ONE,
            $setting->active_design
        );
    }

    public function test_header_design_can_be_changed(): void
    {
        $setting = HeaderSetting::current();

        $setting->update([
            'active_design' => HeaderSetting::DESIGN_TWO,
        ]);

        $this->assertSame(
            HeaderSetting::DESIGN_TWO,
            $setting->fresh()->active_design
        );

        $this->assertSame(
            HeaderSetting::DESIGN_TWO,
            HeaderSetting::activeDesign()
        );
    }

    public function test_only_one_default_settings_record_is_created(): void
    {
        $first = HeaderSetting::current();
        $second = HeaderSetting::current();

        $this->assertSame(
            $first->id,
            $second->id
        );

        $this->assertDatabaseCount(
            'header_settings',
            1
        );
    }

    public function test_available_header_designs_are_registered(): void
    {
        $this->assertSame(
            [
                HeaderSetting::DESIGN_ONE,
                HeaderSetting::DESIGN_TWO,
            ],
            HeaderSetting::availableDesigns()
        );
    }
}
