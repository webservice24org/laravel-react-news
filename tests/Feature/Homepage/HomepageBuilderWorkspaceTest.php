<?php

namespace Tests\Feature\Homepage;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HomepageBuilderWorkspaceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        try {
            DB::rollBack();
        } finally {
            parent::tearDown();
        }
    }

    private function admin(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Admin', 'web'));
        $this->actingAs($user);
    }

    private function owner(string $key): int
    {
        return (int) DB::table('homepage_layouts')->where('key', $key)->value('id');
    }

    private function fixture(int $order, bool $status = true, string $key = 'classic-news'): int
    {
        return (int) DB::table('home_sections')->insertGetId(['content_type' => 'news', 'type' => 'category-grid', 'limit' => 5, 'homepage_layout_id' => $this->owner($key), 'order' => $order, 'status' => $status]);
    }

    public function test_classic_workspace_includes_inactive_and_excludes_foreign_sections(): void
    {
        $this->admin();
        $a = $this->fixture(1);
        $b = $this->fixture(2, false);
        $this->fixture(3, true, 'magazine-edition');
        $this->get('/admin/homepage-builder')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Admin/HomepageBuilder')->where('builderLayout', 'classic-news')->where('builderWritable', true)->has('sections', 2)->where('sections.0.id', $a)->where('sections.1.id', $b));
    }

    public function test_magazine_workspace_is_read_only_and_scoped(): void
    {
        $this->admin();
        $this->fixture(1);
        $id = $this->fixture(2, false, 'magazine-edition');
        $this->get('/admin/homepage-builder?layout=magazine-edition')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Admin/HomepageBuilder')->where('builderLayout', 'magazine-edition')->where('builderWritable', false)->has('sections', 1)->where('sections.0.id', $id));
        $this->putJson('/admin/homepage-builder/'.$id.'/status', ['status' => true])->assertNotFound();
    }

    public function test_invalid_layout_is_rejected(): void
    {
        $this->admin();
        $this->get('/admin/homepage-builder?layout=unknown')->assertNotFound();
        $this->get('/admin/homepage-builder?layout[]=classic-news')->assertNotFound();
    }
}
