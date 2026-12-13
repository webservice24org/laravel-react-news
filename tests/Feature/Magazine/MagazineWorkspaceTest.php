<?php

namespace Tests\Feature\Magazine;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagazineWorkspaceTest extends TestCase
{
    public function test_guest_cannot_open_workspace(): void
    {
        $this->get(route('admin.magazine-workspace.index'))->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_open_workspace(): void
    {
        DB::beginTransaction();
        try {
            $this->actingAs(User::factory()->create())->get(route('admin.magazine-workspace.index'))->assertForbidden();
        } finally {
            DB::rollBack();
        }
    }

    public function test_admin_workspace_is_read_only_and_has_typed_api_entrypoint(): void
    {
        DB::beginTransaction();
        try {
            $user = User::factory()->create();
            $user->assignRole(Role::findOrCreate('Admin', 'web'));
            $tables = ['magazine_editions', 'magazine_edition_articles', 'magazine_edition_events', 'homepage_settings', 'homepage_layouts', 'homepage_layout_activations', 'home_sections'];
            $before = [];
            foreach ($tables as $table) {
                $before[$table] = DB::table($table)->orderBy('id')->get()->toJson();
            }
            $this->withoutVite();
            $this->actingAs($user)->get(route('admin.magazine-workspace.index'))->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Admin/MagazineEditions/Index')
                    ->where('apiBase', route('admin.magazine-editions.index', absolute: false))
                    ->where('workspaceUrl', route('admin.magazine-workspace.index', absolute: false))
                    ->where('timezone', 'Asia/Dhaka'));
            $this->getJson(route('admin.magazine-editions.index'))->assertOk()->assertJsonStructure(['data', 'total', 'current_page', 'per_page', 'last_page']);
            foreach ($tables as $table) {
                $this->assertSame($before[$table], DB::table($table)->orderBy('id')->get()->toJson());
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_workspace_route_does_not_shadow_any_backend_endpoint(): void
    {
        $routes = Route::getRoutes();
        $this->assertSame(['GET', 'HEAD'], $routes->getByName('admin.magazine-workspace.index')?->methods());
        foreach (['index', 'show', 'preview', 'store', 'generate', 'update', 'history.index', 'history.show'] as $name) {
            $this->assertNotNull($routes->getByName('admin.magazine-editions.'.$name));
        }
    }
}
