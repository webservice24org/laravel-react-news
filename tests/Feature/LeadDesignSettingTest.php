<?php

namespace Tests\Feature;

use App\Models\LeadDesignSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadDesignSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_designs_are_defined(): void
    {
        $this->assertSame(
            ['design-1', 'design-2'],
            LeadDesignSetting::availableDesigns()
        );
    }

    public function test_default_design_is_design_one(): void
    {
        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_current_creates_setting_when_missing(): void
    {
        $this->assertDatabaseCount(
            'lead_design_settings',
            0
        );

        $setting = LeadDesignSetting::current();

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            $setting->active_design
        );

        $this->assertDatabaseCount(
            'lead_design_settings',
            1
        );
    }

    public function test_current_reuses_existing_setting(): void
    {
        $first = LeadDesignSetting::current();

        $second = LeadDesignSetting::current();

        $this->assertSame(
            $first->id,
            $second->id
        );

        $this->assertDatabaseCount(
            'lead_design_settings',
            1
        );
    }

    public function test_design_two_can_be_selected(): void
    {
        LeadDesignSetting::current()->update([
            'active_design' => LeadDesignSetting::DESIGN_TWO,
        ]);

        $this->assertSame(
            LeadDesignSetting::DESIGN_TWO,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_invalid_design_falls_back_to_design_one(): void
    {
        LeadDesignSetting::current()->update([
            'active_design' => 'invalid-design',
        ]);

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_setting_is_not_duplicated_after_updates(): void
    {
        LeadDesignSetting::current()->update([
            'active_design' => LeadDesignSetting::DESIGN_TWO,
        ]);

        LeadDesignSetting::current()->update([
            'active_design' => LeadDesignSetting::DESIGN_ONE,
        ]);

        $this->assertDatabaseCount(
            'lead_design_settings',
            1
        );
    }
}
