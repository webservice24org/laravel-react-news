<?php

namespace Tests\Feature\Magazine;

use App\Models\MagazineEditionEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagazineAuditHistoryTest extends TestCase
{
    private const BASE = '/admin/magazine-editions';

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Admin', 'web'));
        $this->actingAs($user);

        return $user;
    }

    private function edition(int $month = 12): int
    {
        return (int) $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2026, 'month' => $month])->assertCreated()->json('data.id');
    }

    private function history(int $id): string
    {
        return self::BASE.'/'.$id.'/history';
    }

    public function test_guest_is_rejected(): void
    {
        $this->getJson($this->history(1))->assertUnauthorized();
        $this->getJson($this->history(1).'/1')->assertUnauthorized();
    }

    public function test_non_admin_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson($this->history(1))->assertForbidden();
        $this->getJson($this->history(1).'/1')->assertForbidden();
    }

    public function test_order_filter_pagination_and_diff(): void
    {
        $actor = $this->admin();
        $id = $this->edition();
        $this->patchJson(self::BASE.'/'.$id, ['version' => 1, 'title' => 'New title'])->assertOk();
        $this->getJson($this->history($id).'?per_page=1')->assertOk()->assertJsonPath('total', 2)->assertJsonPath('data.0.new_version', 2)->assertJsonPath('data.0.actor.id', (int) $actor->getKey())->assertJsonPath('data.0.changed_fields.title.before', 'monthly-2026-12')->assertJsonPath('data.0.changed_fields.title.after', 'New title');
        $this->getJson($this->history($id).'?per_page=1&page=2')->assertOk()->assertJsonPath('data.0.new_version', 1);
        $this->getJson($this->history($id).'?action=create')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.before_snapshot', null);
    }

    public function test_event_detail_is_edition_scoped_and_read_only(): void
    {
        $this->admin();
        $id = $this->edition();
        $other = $this->edition(11);
        $event = (int) MagazineEditionEvent::query()->where('magazine_edition_id', $id)->value('id');
        $before = DB::table('magazine_edition_events')->orderBy('id')->get()->toJson();
        $this->getJson($this->history($id).'/'.$event)->assertOk()->assertJsonPath('data.id', $event)->assertJsonMissingPath('data.actor.email')->assertHeader('Cache-Control');
        $this->getJson($this->history($other).'/'.$event)->assertNotFound();
        $this->assertSame($before, DB::table('magazine_edition_events')->orderBy('id')->get()->toJson());
        $this->deleteJson($this->history($id).'/'.$event)->assertStatus(405);
    }

    public function test_invalid_filters_and_missing_edition(): void
    {
        $this->admin();
        $id = $this->edition();
        foreach (['page=0', 'per_page=101', 'action=delete', 'actor_id=1', 'page[]=1'] as $query) {
            $this->getJson($this->history($id).'?'.$query)->assertUnprocessable();
        }
        $this->getJson($this->history(999999999))->assertNotFound();
    }

    public function test_deleted_actor_is_recovered_from_snapshot(): void
    {
        $actor = $this->admin();
        $id = $this->edition();
        $actorId = (int) $actor->getKey();
        $this->admin();
        $actor->delete();
        $this->getJson($this->history($id))->assertOk()->assertJsonPath('data.0.actor.type', 'deleted')->assertJsonPath('data.0.actor.id', $actorId);
    }

    public function test_system_actor_is_distinguished(): void
    {
        $this->artisan('magazine:generate-drafts', ['--date' => '2026-12-08'])->assertExitCode(0);
        $id = (int) DB::table('magazine_editions')->where('edition_key', 'monthly-2026-12')->value('id');
        $this->admin();
        $this->getJson($this->history($id))->assertOk()->assertJsonPath('data.0.actor.type', 'system')->assertJsonPath('data.0.actor.id', null);
    }
}
