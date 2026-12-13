<?php

namespace Tests\Feature\Admin;

use App\Models\LeadDesignSetting;
use App\Models\User;
use App\Services\Frontend\LeadDesignResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class LeadDesignControllerTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsLeadAdmin(): void
    {
        $admin = User::factory()->create();

        // Configure the same admin role/permission used by
        // your existing HeaderDesignControllerTest.
        //
        // Example for Spatie:
        // $admin->assignRole('admin');

        $this->actingAs($admin);

        $this->assertTrue(
            Gate::forUser($admin)->allows('manage-lead-design'),
            'Configure an authorized admin user for this test.'
        );
    }

    public function test_guest_cannot_open_lead_design_manager(): void
    {
        $this->get(route('admin.lead-designs.index'))
            ->assertRedirect();
    }

    public function test_guest_cannot_update_lead_design(): void
    {
        $this->put(route('admin.lead-designs.update'), [
            'active_design' => LeadDesignSetting::DESIGN_TWO,
        ])->assertRedirect();

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_admin_can_open_lead_design_manager(): void
    {
        $this->actingAsLeadAdmin();

        $this->get(route('admin.lead-designs.index'))
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->component('Admin/LeadDesigns/Index')
                    ->where('activeDesign', LeadDesignSetting::DESIGN_ONE)
                    ->has('availableDesigns', 2)
            );
    }

    public function test_admin_can_select_design_two(): void
    {
        $this->actingAsLeadAdmin();

        $this->put(route('admin.lead-designs.update'), [
            'active_design' => LeadDesignSetting::DESIGN_TWO,
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            LeadDesignSetting::DESIGN_TWO,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_admin_can_switch_back_to_design_one(): void
    {
        $this->actingAsLeadAdmin();

        LeadDesignSetting::current()->update([
            'active_design' => LeadDesignSetting::DESIGN_TWO,
        ]);

        $this->put(route('admin.lead-designs.update'), [
            'active_design' => LeadDesignSetting::DESIGN_ONE,
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_invalid_design_is_rejected(): void
    {
        $this->actingAsLeadAdmin();

        $this->put(route('admin.lead-designs.update'), [
            'active_design' => 'design-999',
        ])->assertSessionHasErrors('active_design');

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_missing_design_is_rejected(): void
    {
        $this->actingAsLeadAdmin();

        $this->put(route('admin.lead-designs.update'), [])
            ->assertSessionHasErrors('active_design');

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_array_design_value_is_rejected(): void
    {
        $this->actingAsLeadAdmin();

        $this->put(route('admin.lead-designs.update'), [
            'active_design' => ['design-1'],
        ])->assertSessionHasErrors('active_design');

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_unauthorized_user_cannot_change_design(): void
    {
        $user = User::factory()->create();

        // Explicitly configure this user as non-admin using
        // your project's role/permission system.

        if (Gate::forUser($user)->allows('manage-lead-design')) {
            $this->fail(
                'The test user must not have lead-design management permission.'
            );
        }

        $this->actingAs($user)
            ->put(route('admin.lead-designs.update'), [
                'active_design' => LeadDesignSetting::DESIGN_TWO,
            ])
            ->assertForbidden();

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_whitespace_design_is_rejected(): void
    {
        $this->actingAsLeadAdmin();

        $this->put(route('admin.lead-designs.update'), [
            'active_design' => 'design-2-invalid',
        ])->assertSessionHasErrors('active_design');

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_failed_validation_preserves_previous_selection(): void
    {
        $this->actingAsLeadAdmin();

        LeadDesignSetting::current()->update([
            'active_design' => LeadDesignSetting::DESIGN_TWO,
        ]);

        $this->put(route('admin.lead-designs.update'), [
            'active_design' => 'not-allowed',
        ])->assertSessionHasErrors('active_design');

        $this->assertSame(
            LeadDesignSetting::DESIGN_TWO,
            LeadDesignSetting::activeDesign()
        );
    }

    public function test_admin_update_invalidates_resolver_cache(): void
    {
        $this->actingAsLeadAdmin();

        $resolver = app(
            LeadDesignResolver::class
        );

        $resolver->clearCache();

        $this->assertSame(
            LeadDesignSetting::DESIGN_ONE,
            $resolver->activeDesign()
        );

        $this->put(route('admin.lead-designs.update'), [
            'active_design' => LeadDesignSetting::DESIGN_TWO,
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            LeadDesignSetting::DESIGN_TWO,
            $resolver->activeDesign()
        );
    }
}
