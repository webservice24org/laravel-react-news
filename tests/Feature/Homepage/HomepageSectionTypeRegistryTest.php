<?php

namespace Tests\Feature\Homepage;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HomepageSectionTypeRegistryTest extends TestCase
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

    public function test_choices_are_layout_scoped(): void
    {
        $this->admin();
        $this->get('/admin/homepage-builder')->assertOk()->assertInertia(fn (Assert $page) => $page->has('sectionChoices', 10)->where('sectionChoices.0.key', 'category-five-split'));
        $this->get('/admin/homepage-builder?layout=magazine-edition')->assertOk()->assertInertia(fn (Assert $page) => $page->has('sectionChoices', 0));
    }

    public function test_unknown_and_mismatched_types_are_rejected(): void
    {
        $this->admin();
        $before = DB::table('home_sections')->orderBy('id')->get()->toJson();
        foreach (['unknown', 'video-grid'] as $type) {
            $this->postJson('/admin/homepage-builder', ['type' => $type, 'content_type' => 'news', 'limit' => 5])->assertUnprocessable()->assertJsonValidationErrors('type');
        }
        $this->assertSame($before, DB::table('home_sections')->orderBy('id')->get()->toJson());
    }

    public function test_existing_legacy_pair_can_be_retained_but_not_introduced(): void
    {
        $this->admin();
        $data = ['type' => 'five_split', 'content_type' => 'news', 'limit' => 5];
        $id = DB::table('home_sections')->insertGetId($data + ['homepage_layout_id' => $this->owner('classic-news'), 'order' => 1, 'status' => true]);
        $this->put('/admin/homepage-builder/'.$id, $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->putJson('/admin/homepage-builder/'.$id, array_replace($data, ['type' => 'unknown']))->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->postJson('/admin/homepage-builder', $data)->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->assertDatabaseHas('home_sections', ['id' => $id, 'type' => 'five_split']);
    }
}
