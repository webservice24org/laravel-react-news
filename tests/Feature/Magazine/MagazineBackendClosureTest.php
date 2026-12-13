<?php

namespace Tests\Feature\Magazine;

use App\Models\MagazineEditionEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagazineBackendClosureTest extends TestCase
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

    private function createDraft(): int
    {
        return (int) $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2026, 'month' => 12])->assertCreated()->json('data.id');
    }

    /** @return array<string, string> */
    private function snapshot(): array
    {
        $rows = [];
        foreach (['homepage_settings', 'homepage_layouts', 'homepage_layout_activations', 'home_sections', 'magazine_editions', 'magazine_edition_articles', 'magazine_edition_events'] as $table) {
            $rows[$table] = DB::table($table)->orderBy('id')->get()->toJson();
        }

        return $rows;
    }

    public function test_all_eight_endpoints_form_one_consistent_draft_workflow(): void
    {
        $actor = $this->admin();
        $before = $this->snapshot();
        $this->getJson(self::BASE)->assertOk()->assertJsonPath('total', 0);
        $this->getJson(self::BASE.'/generation-preview')->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame($before, $this->snapshot());
        $this->postJson(self::BASE.'/generate')->assertCreated()->assertJsonCount(2, 'data');
        $this->postJson(self::BASE.'/generate')->assertOk()->assertJsonCount(2, 'data');
        $id = $this->createDraftForAnotherPeriod();
        $url = self::BASE.'/'.$id;
        $this->getJson($url)->assertOk()->assertJsonPath('data.version', 1);
        $this->patchJson($url, ['version' => 1, 'title' => 'Closure edition'])->assertOk()->assertJsonPath('data.version', 2);
        $changed = $this->snapshot();
        $this->patchJson($url, ['version' => 1, 'title' => 'Stale'])->assertConflict()->assertJsonPath('code', 'stale_version');
        $this->patchJson($url, ['version' => 2, 'title' => 'Closure edition'])->assertOk()->assertJsonPath('data.version', 2);
        $event = (int) $this->getJson($url.'/history')->assertOk()->assertJsonPath('total', 2)->assertJsonPath('data.0.actor.id', (int) $actor->getKey())->json('data.0.id');
        $this->getJson($url.'/history/'.$event)->assertOk()->assertJsonPath('data.changed_fields.title.after', 'Closure edition');
        $this->getJson($url)->assertOk()->assertJsonPath('data.status', 'draft');
        $this->assertSame($changed, $this->snapshot());
        foreach (['homepage_settings', 'homepage_layouts', 'homepage_layout_activations', 'home_sections', 'magazine_edition_articles'] as $table) {
            $this->assertSame($before[$table], $changed[$table]);
        }
        $this->assertFalse(config('magazine.scheduler_enabled'));
    }

    private function createDraftForAnotherPeriod(): int
    {
        return (int) $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 1900, 'month' => 1])->assertCreated()->json('data.id');
    }

    public function test_unknown_actor_and_snapshot_privacy(): void
    {
        $this->admin();
        $id = $this->createDraft();
        $url = self::BASE.'/'.$id;
        $this->patchJson($url, ['version' => 1, 'title' => 'New title'])->assertOk();
        $event = (int) DB::table('magazine_edition_events')->where('magazine_edition_id', $id)->where('action', 'update_metadata')->value('id');
        // Synthetic legacy event, confined to this test transaction.
        DB::table('magazine_edition_events')->where('id', $event)->update([
            'actor_id' => null,
            'before_snapshot' => json_encode(['title' => 'Old title', 'password' => 'fixture-secret', 'email' => 'private@example.test'], JSON_THROW_ON_ERROR),
            'after_snapshot' => json_encode(['title' => 'New title', 'token' => 'fixture-secret', 'remember_token' => 'fixture-secret'], JSON_THROW_ON_ERROR),
        ]);
        $before = $this->snapshot();
        $this->getJson($url.'/history/'.$event)->assertOk()->assertJsonPath('data.actor.type', 'unknown')->assertJsonPath('data.actor.id', null)->assertJsonMissingPath('data.actor.email')->assertJsonMissingPath('data.before_snapshot.password')->assertJsonMissingPath('data.before_snapshot.email')->assertJsonMissingPath('data.after_snapshot.token')->assertJsonMissingPath('data.after_snapshot.remember_token')->assertDontSee('fixture-secret');
        $this->getJson($url.'/history?action=update_metadata')->assertOk()->assertJsonPath('data.0.actor.type', 'unknown')->assertJsonMissingPath('data.0.before_snapshot.password')->assertJsonMissingPath('data.0.after_snapshot.token')->assertDontSee('fixture-secret');
        $this->assertSame($before, $this->snapshot());
    }

    public function test_metadata_audit_failure_rolls_back_then_retry_succeeds(): void
    {
        $this->admin();
        $id = $this->createDraft();
        $url = self::BASE.'/'.$id;
        $before = $this->snapshot();
        MagazineEditionEvent::creating(static fn (): bool => false);
        try {
            $this->patchJson($url, ['version' => 1, 'title' => 'Retry title'])->assertStatus(500)->assertExactJson(['message' => 'edition_operation_failed', 'code' => 'edition_operation_failed']);
            $this->assertSame($before, $this->snapshot());
        } finally {
            MagazineEditionEvent::flushEventListeners();
        }
        $this->patchJson($url, ['version' => 1, 'title' => 'Retry title'])->assertOk()->assertJsonPath('data.version', 2);
        $this->getJson($url.'/history')->assertOk()->assertJsonPath('total', 2)->assertJsonPath('data.0.changed_fields.title.after', 'Retry title');
    }

    public function test_audit_isolation_and_unsupported_mutations_leave_rows_unchanged(): void
    {
        $this->admin();
        $id = $this->createDraft();
        $other = $this->createDraftForAnotherPeriod();
        $event = (int) DB::table('magazine_edition_events')->where('magazine_edition_id', $id)->value('id');
        $url = self::BASE.'/'.$id.'/history/'.$event;
        $before = $this->snapshot();
        $this->getJson(self::BASE.'/'.$other.'/history/'.$event)->assertNotFound();
        $this->postJson($url)->assertStatus(405);
        $this->patchJson($url, ['action' => 'create'])->assertStatus(405);
        $this->deleteJson($url)->assertStatus(405);
        $this->assertSame($before, $this->snapshot());
    }
}
