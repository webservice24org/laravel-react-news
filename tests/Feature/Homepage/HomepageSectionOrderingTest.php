<?php

namespace Tests\Feature\Homepage;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HomepageSectionOrderingTest extends TestCase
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

    private function snapshot(): string
    {
        return DB::table('home_sections')->orderBy('id')->get()->toJson();
    }

    public function test_active_reorder_preserves_inactive_slots_and_foreign_rows(): void
    {
        $this->admin();
        $a = $this->fixture(10);
        $hidden = $this->fixture(20, false);
        $b = $this->fixture(30);
        $foreign = $this->fixture(99, true, 'magazine-edition');
        $this->post('/admin/homepage-builder/order', ['order' => [$b, $a]])->assertRedirect()->assertSessionHasNoErrors();
        foreach ([$b, $hidden, $a] as $index => $id) {
            $this->assertDatabaseHas('home_sections', ['id' => $id, 'order' => $index + 1]);
        }
        $this->assertDatabaseHas('home_sections', ['id' => $hidden, 'status' => false]);
        $this->assertDatabaseHas('home_sections', ['id' => $foreign, 'order' => 99]);
        $before = $this->snapshot();
        $this->post('/admin/homepage-builder/order', ['order' => [$b, $a]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($before, $this->snapshot());
    }

    public function test_partial_duplicate_inactive_and_invalid_lists_are_rejected(): void
    {
        $this->admin();
        $a = $this->fixture(1);
        $b = $this->fixture(2);
        $hidden = $this->fixture(3, false);
        $before = $this->snapshot();
        foreach ([[$a], [$a, $a], [$a, $b, $hidden], [0, $b], ['bad', $b], ['x' => $a, 'y' => $b], []] as $order) {
            $this->postJson('/admin/homepage-builder/order', ['order' => $order])->assertUnprocessable();
            $this->assertSame($before, $this->snapshot());
        }
    }

    public function test_foreign_and_unknown_ids_are_rejected_without_changes(): void
    {
        $this->admin();
        $a = $this->fixture(1);
        $foreign = $this->fixture(2, true, 'magazine-edition');
        $before = $this->snapshot();
        foreach ([$foreign, $foreign + 100000] as $id) {
            $this->postJson('/admin/homepage-builder/order', ['order' => [$a, $id]])->assertNotFound();
            $this->putJson('/admin/homepage-builder/'.$id.'/status', ['status' => false])->assertNotFound();
            $this->assertSame($before, $this->snapshot());
        }
    }

    public function test_status_preserves_order_and_is_idempotent(): void
    {
        $this->admin();
        $id = $this->fixture(9);
        $url = '/admin/homepage-builder/'.$id.'/status';
        $this->put($url, ['status' => false])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('home_sections', ['id' => $id, 'order' => 9, 'status' => false]);
        $before = $this->snapshot();
        $this->put($url, ['status' => false])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($before, $this->snapshot());
        $this->put($url, ['status' => true])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('home_sections', ['id' => $id, 'order' => 9, 'status' => true]);
    }

    public function test_spoofing_invalid_status_and_non_admin_are_rejected(): void
    {
        $this->admin();
        $id = $this->fixture(1);
        $url = '/admin/homepage-builder/'.$id.'/status';
        $before = $this->snapshot();
        $this->putJson($url, ['status' => 'bad'])->assertUnprocessable();
        $this->putJson($url, ['status' => false, 'layout' => 'magazine-edition'])->assertUnprocessable();
        $this->postJson('/admin/homepage-builder/order', ['order' => [$id], 'homepage_layout_id' => 2])->assertUnprocessable();
        $this->actingAs(User::factory()->create());
        $this->putJson($url, ['status' => false])->assertForbidden();
        $this->postJson('/admin/homepage-builder/order', ['order' => [$id]])->assertForbidden();
        $this->assertSame($before, $this->snapshot());
    }
}
