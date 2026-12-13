<?php

namespace Tests\Feature\Magazine;

use App\Models\MagazineEdition;
use App\Models\MagazineEditionEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagazineEditionAdminEndpointTest extends TestCase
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
        $actor = User::factory()->create();
        $actor->assignRole(Role::findOrCreate('Admin', 'web'));
        $this->actingAs($actor);

        return $actor;
    }

    /** @return array<string, int|string> */
    private function monthly(): array
    {
        return ['type' => 'monthly', 'year' => 2026, 'month' => 12];
    }

    private function createEdition(): int
    {
        return (int) $this->postJson(self::BASE, $this->monthly())->assertCreated()->json('data.id');
    }

    public function test_guest_cannot_access_any_endpoint(): void
    {
        $this->getJson(self::BASE)->assertUnauthorized();
        $this->getJson(self::BASE.'/1')->assertUnauthorized();
        $this->getJson(self::BASE.'/generation-preview')->assertUnauthorized();
        $this->postJson(self::BASE, $this->monthly())->assertUnauthorized();
        $this->postJson(self::BASE.'/generate')->assertUnauthorized();
        $this->patchJson(self::BASE.'/1', ['version' => 1])->assertUnauthorized();
    }

    public function test_non_admin_cannot_access_any_endpoint(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson(self::BASE)->assertForbidden();
        $this->getJson(self::BASE.'/1')->assertForbidden();
        $this->getJson(self::BASE.'/generation-preview')->assertForbidden();
        $this->postJson(self::BASE, $this->monthly())->assertForbidden();
        $this->postJson(self::BASE.'/generate')->assertForbidden();
        $this->patchJson(self::BASE.'/1', ['version' => 1])->assertForbidden();
        $this->assertSame(0, MagazineEdition::query()->count());
    }

    public function test_listing_and_preview_are_read_only(): void
    {
        $this->admin();
        $this->getJson(self::BASE)->assertOk()->assertJsonPath('total', 0)->assertHeader('Cache-Control');
        $this->getJson(self::BASE.'/generation-preview')->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame(0, MagazineEdition::query()->count());
        $this->assertSame(0, MagazineEditionEvent::query()->count());
    }

    public function test_manual_creation_and_replay_preserve_actor(): void
    {
        $actor = $this->admin();
        $id = $this->createEdition();
        $this->postJson(self::BASE, $this->monthly())->assertOk()->assertJsonPath('data.id', $id);
        $this->getJson(self::BASE.'/'.$id)->assertOk()->assertJsonPath('data.edition_key', 'monthly-2026-12');
        $this->assertDatabaseHas('magazine_edition_events', ['magazine_edition_id' => $id, 'actor_id' => $actor->getKey(), 'action' => 'create']);
        $this->assertSame(1, MagazineEditionEvent::query()->count());
    }

    public function test_weekly_creation_and_overlap_filters(): void
    {
        $this->admin();
        $this->createEdition();
        $this->postJson(self::BASE, ['type' => 'weekly', 'year' => 2026, 'week' => 53])->assertCreated();
        $this->getJson(self::BASE.'?type=weekly&calendar_year=2027&calendar_month=1&per_page=1')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.edition_key', 'weekly-2026-w53');
        $this->getJson(self::BASE.'?type=monthly&status=draft&year=2026')->assertOk()->assertJsonPath('total', 1);
    }

    public function test_invalid_filters_and_periods_are_rejected(): void
    {
        $this->admin();
        $this->getJson(self::BASE.'?per_page=101')->assertUnprocessable();
        $this->getJson(self::BASE.'?calendar_month=1')->assertUnprocessable();
        $this->getJson(self::BASE.'?week=50')->assertUnprocessable();
        $this->postJson(self::BASE, ['type' => 'weekly', 'year' => 2027, 'week' => 53])->assertUnprocessable();
        $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2026, 'month' => 13])->assertUnprocessable();
        $this->assertSame(0, MagazineEdition::query()->count());
    }

    public function test_actor_and_lifecycle_spoofing_are_rejected(): void
    {
        $this->admin();
        $this->postJson(self::BASE, $this->monthly() + ['actor_id' => 999])->assertUnprocessable();
        $this->postJson(self::BASE.'/generate', ['actor_id' => 999])->assertUnprocessable();
        $id = $this->createEdition();
        $this->patchJson(self::BASE.'/'.$id, ['version' => 1, 'status' => 'published'])->assertUnprocessable();
        $this->patchJson(self::BASE.'/'.$id, ['version' => 1, 'updated_by' => 999])->assertUnprocessable();
        $this->assertSame(1, MagazineEditionEvent::query()->count());
    }

    public function test_explicit_generation_attributes_actor_and_is_idempotent(): void
    {
        $actor = $this->admin();
        $this->postJson(self::BASE.'/generate')->assertCreated()->assertJsonCount(2, 'data');
        $this->postJson(self::BASE.'/generate')->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame(2, MagazineEdition::query()->count());
        $this->assertSame(2, MagazineEditionEvent::query()->where('actor_id', $actor->getKey())->count());
    }

    public function test_metadata_version_conflict_and_noop(): void
    {
        $actor = $this->admin();
        $id = $this->createEdition();
        $this->patchJson(self::BASE.'/'.$id, ['version' => 1, 'title' => 'Special edition'])->assertOk()->assertJsonPath('data.version', 2);
        $this->patchJson(self::BASE.'/'.$id, ['version' => 1, 'title' => 'Other title'])->assertConflict()->assertJsonPath('code', 'stale_version');
        $this->patchJson(self::BASE.'/'.$id, ['version' => 2, 'title' => 'Special edition'])->assertOk()->assertJsonPath('data.version', 2);
        $this->assertDatabaseHas('magazine_edition_events', ['magazine_edition_id' => $id, 'actor_id' => $actor->getKey(), 'action' => 'update_metadata']);
        $this->assertSame(2, MagazineEditionEvent::query()->count());
    }

    public function test_slug_conflict_and_invalid_cover_are_safe(): void
    {
        $this->admin();
        $id = $this->createEdition();
        $other = (int) $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2027, 'month' => 1])->assertCreated()->json('data.id');
        $this->patchJson(self::BASE.'/'.$other, ['version' => 1, 'slug' => 'special-edition'])->assertOk();
        $this->patchJson(self::BASE.'/'.$id, ['version' => 1, 'slug' => 'special-edition'])->assertConflict()->assertJsonPath('code', 'slug_conflict');
        $this->patchJson(self::BASE.'/'.$id, ['version' => 1, 'cover_image' => '../bad.php'])->assertUnprocessable()->assertJsonPath('code', 'invalid_edition_input');
    }

    public function test_missing_editions_return_not_found(): void
    {
        $this->admin();
        $this->getJson(self::BASE.'/2147483647')->assertNotFound();
        $this->patchJson(self::BASE.'/2147483647', ['version' => 1, 'title' => 'Missing'])->assertNotFound();
        $this->getJson(self::BASE.'/not-an-id')->assertNotFound();
    }

    public function test_internal_audit_failure_is_sanitized_and_rolled_back(): void
    {
        $this->admin();
        MagazineEditionEvent::creating(static fn (): bool => false);
        try {
            $this->postJson(self::BASE, $this->monthly())->assertStatus(500)->assertExactJson(['message' => 'edition_operation_failed', 'code' => 'edition_operation_failed']);
            $this->assertSame(0, MagazineEdition::query()->count());
            $this->assertSame(0, MagazineEditionEvent::query()->count());
        } finally {
            MagazineEditionEvent::flushEventListeners();
        }
    }

    public function test_admin_writes_preserve_classic_and_scheduler_state(): void
    {
        $this->admin();
        $before = DB::table('homepage_settings')->get()->toJson();
        $history = DB::table('homepage_layout_activations')->get()->toJson();
        $id = $this->createEdition();
        $this->patchJson(self::BASE.'/'.$id, ['version' => 1, 'title' => 'Updated'])->assertOk();
        $this->assertSame($before, DB::table('homepage_settings')->get()->toJson());
        $this->assertSame($history, DB::table('homepage_layout_activations')->get()->toJson());
        $this->assertFalse(config('magazine.scheduler_enabled'));
        $this->assertDatabaseHas('magazine_editions', ['id' => $id, 'status' => 'draft']);
    }

    public function test_admin_generation_rolls_back_both_drafts_on_second_audit_failure(): void
    {
        $this->admin();
        $attempts = 0;
        MagazineEditionEvent::creating(static function () use (&$attempts): bool {
            $attempts++;

            return $attempts !== 2;
        });
        try {
            $this->postJson(self::BASE.'/generate')->assertStatus(500)->assertExactJson(['message' => 'edition_operation_failed', 'code' => 'edition_operation_failed']);
            $this->assertSame(0, MagazineEdition::query()->count());
            $this->assertSame(0, MagazineEditionEvent::query()->count());
        } finally {
            MagazineEditionEvent::flushEventListeners();
        }
        $this->postJson(self::BASE.'/generate')->assertCreated();
        $this->assertSame(2, MagazineEdition::query()->count());
        $this->assertSame(2, MagazineEditionEvent::query()->count());
    }
}
