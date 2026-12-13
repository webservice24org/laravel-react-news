<?php

namespace Tests\Feature\Homepage;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HomepageSectionCrudTest extends TestCase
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

    private function data(): array
    {
        return ['content_type' => 'news', 'type' => 'category-grid', 'limit' => 5];
    }

    private function fixture(string $key): int
    {
        return (int) DB::table('home_sections')->insertGetId($this->data() + ['homepage_layout_id' => $this->owner($key), 'order' => 99, 'status' => true]);
    }

    public function test_classic_create_update_delete(): void
    {
        $this->admin();
        $foreign = $this->fixture('magazine-edition');
        $this->post('/admin/homepage-builder', $this->data())->assertRedirect()->assertSessionHasNoErrors();
        $id = DB::table('home_sections')->where('homepage_layout_id', $this->owner('classic-news'))->max('id');
        $this->assertNotNull($id);
        $this->put('/admin/homepage-builder/'.$id, array_replace($this->data(), ['limit' => 7]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('home_sections', ['id' => $id, 'limit' => 7, 'homepage_layout_id' => $this->owner('classic-news')]);
        $this->delete('/admin/homepage-builder/'.$id)->assertRedirect();
        $this->assertDatabaseMissing('home_sections', ['id' => $id]);
        $this->assertDatabaseHas('home_sections', ['id' => $foreign, 'order' => 99]);
    }

    public function test_foreign_mutations_are_rejected(): void
    {
        $this->admin();
        $id = $this->fixture('magazine-edition');
        $classic = $this->fixture('classic-news');
        $before = DB::table('home_sections')->orderBy('id')->get()->toJson();
        $this->putJson('/admin/homepage-builder/'.$id, $this->data())->assertNotFound();
        $this->deleteJson('/admin/homepage-builder/'.$id)->assertNotFound();
        $this->putJson('/admin/homepage-builder/'.$id.'/status', ['status' => false])->assertNotFound();
        $this->postJson('/admin/homepage-builder/order', ['order' => [$classic, $id]])->assertNotFound();
        $this->assertSame($before, DB::table('home_sections')->orderBy('id')->get()->toJson());
    }

    public function test_ownership_and_invalid_payload_rejected(): void
    {
        $this->admin();
        $id = $this->fixture('classic-news');
        $before = DB::table('home_sections')->orderBy('id')->get()->toJson();
        $this->postJson('/admin/homepage-builder', $this->data() + ['homepage_layout_id' => $this->owner('magazine-edition')])->assertUnprocessable()->assertJsonValidationErrors('homepage_layout_id');
        $this->putJson('/admin/homepage-builder/'.$id, $this->data() + ['layout' => 'magazine-edition'])->assertUnprocessable()->assertJsonValidationErrors('layout');
        $this->postJson('/admin/homepage-builder', array_replace($this->data(), ['limit' => 51]))->assertUnprocessable()->assertJsonValidationErrors('limit');
        $this->assertSame($before, DB::table('home_sections')->orderBy('id')->get()->toJson());
    }

    public function test_non_admin_cannot_create(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/admin/homepage-builder', $this->data())->assertForbidden();
    }
}
