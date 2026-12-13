<?php

namespace Tests\Feature\Homepage;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HomepageDesignRouteTest extends TestCase
{
    public function test_guest_cannot_access_manager(): void
    {
        $this->get(route('admin.homepage-designs.index'))->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_manager(): void
    {
        DB::beginTransaction();
        try {
            $user = User::factory()->create();
            $this->actingAs($user)->get(route('admin.homepage-designs.index'))->assertForbidden();
        } finally {
            DB::rollBack();
        }
    }

    public function test_admin_can_read_registered_designs(): void
    {
        DB::beginTransaction();
        try {
            $user = User::factory()->create();
            $user->assignRole(Role::findOrCreate('Admin', 'web'));
            $this->actingAs($user)->get(route('admin.homepage-designs.index'))->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Admin/HomepageDesigns/Index')
                    ->has('availableDesigns', 3)
                    ->where('availableDesigns.0.key', 'classic-news')
                    ->where('availableDesigns.1.key', 'magazine-edition')
                    ->where('availableDesigns.2.key', 'simple-magazine'));
        } finally {
            DB::rollBack();
        }
    }

    public function test_route_is_read_only(): void
    {
        $this->assertSame(['GET', 'HEAD'], Route::getRoutes()->getByName('admin.homepage-designs.index')?->methods());
    }
}
