<?php

namespace Tests\Feature\Homepage;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SimpleMagazineHomepageTest extends TestCase
{
    public function test_selected_simple_magazine_renders_its_homepage(): void
    {
        $layoutId = DB::table('homepage_layouts')
            ->where('key', 'simple-magazine')
            ->value('id');

        DB::table('homepage_settings')
            ->where('id', 1)
            ->update(['active_layout_id' => $layoutId]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-simple-magazine-homepage', false)
            ->assertSee('data-simple-magazine-masthead', false)
            ->assertSee('চাকরির খবর');
    }

    public function test_simple_magazine_is_registered_as_selectable_inertia_design(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('admin.homepage-designs.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('availableDesigns', 3)
                ->where('availableDesigns.2.key', 'simple-magazine')
                ->where('availableDesigns.2.status', 'ready'));
    }

    private function adminUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Admin', 'web'));

        return $user;
    }
}
