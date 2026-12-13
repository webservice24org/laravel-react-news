<?php

namespace Tests\Feature\Magazine;

use App\Domain\Magazine\MagazineArticleRole;
use App\Models\MagazineEditionEvent;
use App\Models\User;
use App\Services\Magazine\MagazineEditorialOrdering;
use App\Services\Magazine\MagazineManualAssignment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class MagazineEditorialAuditTest extends TestCase
{
    private const BASE = '/admin/magazine-editions';

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $this->actor = User::factory()->create(['is_active' => true]);
        $this->actor->assignRole(Role::findOrCreate('Admin', 'web'));
        $this->actingAs($this->actor);
        $this->travelTo(Carbon::parse('2026-12-15 00:00:00', 'Asia/Dhaka'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        DB::rollBack();
        parent::tearDown();
    }

    private function edition(int $month = 12): int
    {
        return (int) $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2026, 'month' => $month])->assertCreated()->json('data.id');
    }

    private function history(int $edition): string
    {
        return self::BASE.'/'.$edition.'/history';
    }

    private function article(): int
    {
        return (int) DB::table('news_posts')->insertGetId([
            'user_id' => $this->actor->id,
            'news_title' => 'Editorial audit fixture',
            'slug' => 'audit-'.bin2hex(random_bytes(8)),
            'news_description' => 'Fixture body',
            'news_thumbnail' => 'test.jpg',
            'status' => 'published',
            'is_active' => true,
            'published_at' => '2026-12-09 00:00:00',
        ]);
    }

    private function event(int $edition, string $action, array $before, array $after, int $version = 2): int
    {
        $event = new MagazineEditionEvent;
        $event->forceFill(['magazine_edition_id' => $edition, 'action' => $action, 'actor_id' => $this->actor->id, 'previous_version' => $version - 1, 'new_version' => $version, 'before_snapshot' => $before, 'after_snapshot' => $after, 'created_at' => now()]);
        $event->saveOrFail();

        return (int) $event->id;
    }

    private function row(int $edition, int $article, int $position = 1, string $role = 'standard'): array
    {
        return ['magazine_edition_id' => $edition, 'news_post_id' => $article, 'position' => $position, 'role' => $role, 'private_note' => 'must not leak'];
    }

    public function test_real_manual_ordering_and_removal_are_visible(): void
    {
        $edition = $this->edition();
        $a = $this->article();
        $b = $this->article();
        $actor = (int) $this->actor->id;
        $manual = new MagazineManualAssignment;
        $manual->assign($edition, 1, $actor, [$a, $b]);
        (new MagazineEditorialOrdering)->update($edition, 2, $actor, [$b, $a], [$a => MagazineArticleRole::Featured]);
        $manual->remove($edition, 3, $actor, [$a]);
        $url = $this->history($edition);
        $this->getJson($url.'?action=assign_articles')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.assignment_changes.0.kind', 'added');
        $this->getJson($url.'?action=update_editorial')->assertOk()->assertJsonPath('data.0.assignment_changes.0.before.position', 1)->assertJsonPath('data.0.assignment_changes.0.after.position', 2)->assertJsonPath('data.0.assignment_changes.0.after.role', 'featured');
        $this->getJson($url.'?action=remove_articles')->assertOk()->assertJsonPath('data.0.assignment_changes.0.kind', 'removed')->assertJsonPath('data.0.assignment_changes.0.after', null);
    }

    public function test_automatic_filter_and_deleted_article_snapshot_are_read_only(): void
    {
        $edition = $this->edition();
        $article = $this->article();
        $event = $this->event($edition, 'assign_automatic_articles', ['assignments' => []], ['assignments' => [$this->row($edition, $article)]]);
        DB::table('news_posts')->where('id', $article)->delete();
        $before = DB::table('magazine_edition_events')->orderBy('id')->get()->toJson();
        $this->getJson($this->history($edition).'?action=assign_automatic_articles&per_page=1')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $event);
        $this->getJson($this->history($edition).'/'.$event)->assertOk()->assertJsonPath('data.after_assignments.0.news_post_id', $article)->assertJsonMissingPath('data.after_assignments.0.private_note')->assertJsonMissingPath('data.actor.email');
        $this->assertSame($before, DB::table('magazine_edition_events')->orderBy('id')->get()->toJson());
    }

    public function test_malformed_and_foreign_snapshots_do_not_invent_differences(): void
    {
        $edition = $this->edition();
        $other = $this->edition(11);
        $event = $this->event($edition, 'update_editorial', ['assignments' => [$this->row($other, 100)]], ['assignments' => []]);
        $this->getJson($this->history($edition).'/'.$event)->assertOk()->assertJsonPath('data.before_assignments', null)->assertJsonPath('data.assignment_changes', null);
        $this->getJson($this->history($other).'/'.$event)->assertNotFound();
    }

    public function test_duplicate_positions_and_unknown_roles_are_invalid(): void
    {
        $edition = $this->edition();
        $event = $this->event($edition, 'update_editorial', ['assignments' => [$this->row($edition, 100), $this->row($edition, 101)]], ['assignments' => [$this->row($edition, 100, 1, 'unknown')]]);
        $this->getJson($this->history($edition).'/'.$event)->assertOk()->assertJsonPath('data.before_assignments', null)->assertJsonPath('data.after_assignments', null)->assertJsonPath('data.assignment_changes', null);
    }

    public function test_deleted_editorial_actor_and_legacy_metadata_remain_compatible(): void
    {
        $edition = $this->edition();
        $actor = (int) $this->actor->id;
        $event = $this->event($edition, 'assign_articles', ['assignments' => []], ['updated_by' => $actor, 'assignments' => [$this->row($edition, 100)]]);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole(Role::findOrCreate('Admin', 'web'));
        $this->actingAs($admin);
        $this->actor->delete();
        $this->getJson($this->history($edition).'/'.$event)->assertOk()->assertJsonPath('data.actor.type', 'deleted')->assertJsonPath('data.actor.id', $actor);
        $this->getJson($this->history($edition).'?action=create')->assertOk()->assertJsonPath('data.0.assignment_changes', null);
    }

    public function test_non_admin_cannot_read_editorial_event(): void
    {
        $edition = $this->edition();
        $event = $this->event($edition, 'assign_articles', ['assignments' => []], ['assignments' => [$this->row($edition, 100)]]);
        $this->actingAs(User::factory()->create());
        $this->getJson($this->history($edition).'?action=assign_articles')->assertForbidden();
        $this->getJson($this->history($edition).'/'.$event)->assertForbidden();
    }
}
