<?php

namespace Tests\Feature\Magazine;

use App\Models\MagazineEditionEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class MagazineArticleEndpointTest extends TestCase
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

    public function test_assignment_order_removal_and_history(): void
    {
        $id = $this->edition();
        $a = $this->article();
        $b = $this->article();
        $url = self::BASE.'/'.$id.'/articles';
        $this->postJson($url.'/assign', ['version' => 1, 'article_ids' => [$a, $b]])->assertOk()->assertJsonPath('data.version', 2);
        $this->patchJson($url.'/editorial', ['version' => 2, 'ordered_article_ids' => [$b, $a], 'roles' => [['article_id' => $a, 'role' => 'featured']]])->assertOk()->assertJsonPath('data.version', 3);
        $this->getJson($url.'?per_page=1')->assertOk()->assertJsonPath('total', 2)->assertJsonPath('data.0.news_post_id', $b);
        $this->deleteJson($url.'/assignments', ['version' => 3, 'article_ids' => [$b]])->assertOk()->assertJsonPath('data.version', 4);
        $this->getJson(self::BASE.'/'.$id.'/history?action=remove_articles')->assertOk()->assertJsonPath('total', 1);
        $this->assertDatabaseHas('news_posts', ['id' => $b]);
    }

    public function test_automatic_preview_and_commit(): void
    {
        $url = self::BASE.'/'.$this->edition().'/articles';
        $this->article();
        $preview = $this->postJson($url.'/automatic/preview', ['limit' => 1])->assertOk()->json('data');
        $this->getJson($url)->assertOk()->assertJsonPath('total', 0);
        $payload = ['version' => $preview['version'], 'as_of' => $preview['asOf'], 'limit' => $preview['limit'], 'article_ids' => array_column($preview['additions'], 'newsPostId'), 'existing' => $preview['existing']];
        $this->postJson($url.'/automatic/commit', $payload)->assertOk()->assertJsonPath('data.version', 2);
        $this->postJson($url.'/automatic/commit', $payload)->assertConflict()->assertJsonPath('code', 'stale_version');
    }

    public function test_candidate_discovery_is_read_only(): void
    {
        $url = self::BASE.'/'.$this->edition().'/articles';
        $id = $this->article();
        $this->getJson($url.'/candidates?search=Editorial%20audit%20fixture')->assertOk()->assertJsonFragment(['id' => $id])->assertJsonMissingPath('data.0.news_description');
        $this->getJson($url)->assertOk()->assertJsonPath('total', 0);
    }

    public function test_invalid_inputs_and_actor_spoofing_are_rejected(): void
    {
        $url = self::BASE.'/'.$this->edition().'/articles';
        $a = $this->article();
        $this->postJson($url.'/assign', ['version' => 1, 'article_ids' => [$a], 'actor_id' => 1])->assertUnprocessable();
        $this->postJson($url.'/assign', ['version' => 1, 'article_ids' => [$a, $a]])->assertUnprocessable();
        $this->patchJson($url.'/editorial', ['version' => 1, 'roles' => [['article_id' => $a, 'role' => 'invalid']]])->assertUnprocessable();
        $this->getJson($url.'?per_page=101')->assertUnprocessable();
        $this->getJson($url)->assertOk()->assertJsonPath('total', 0);
    }

    public function test_cross_edition_removal_and_stale_mutations_are_rejected(): void
    {
        $url = self::BASE.'/'.$this->edition().'/articles';
        $other = self::BASE.'/'.$this->edition(11).'/articles';
        $a = $this->article();
        $this->postJson($url.'/assign', ['version' => 1, 'article_ids' => [$a]])->assertOk();
        $this->deleteJson($other.'/assignments', ['version' => 1, 'article_ids' => [$a]])->assertUnprocessable();
        $this->deleteJson($url.'/assignments', ['version' => 1, 'article_ids' => [$a]])->assertConflict();
        $this->getJson($url)->assertOk()->assertJsonPath('total', 1);
    }

    public function test_non_admin_and_inactive_admin_are_forbidden(): void
    {
        $url = self::BASE.'/'.$this->edition().'/articles';
        $this->actingAs(User::factory()->create(['is_active' => true]));
        $this->getJson($url)->assertForbidden();
        $this->actor->forceFill(['is_active' => false])->save();
        $this->actingAs($this->actor);
        $this->getJson($url)->assertForbidden();
    }

    public function test_audit_failure_is_sanitized_and_rolled_back(): void
    {
        $url = self::BASE.'/'.$this->edition().'/articles';
        $a = $this->article();
        MagazineEditionEvent::creating(static fn (): bool => false);
        try {
            $this->postJson($url.'/assign', ['version' => 1, 'article_ids' => [$a]])->assertStatus(500)->assertExactJson(['message' => 'article_operation_failed', 'code' => 'article_operation_failed']);
        } finally {
            MagazineEditionEvent::flushEventListeners();
        }
        $this->getJson($url)->assertOk()->assertJsonPath('total', 0)->assertJsonPath('version', 1);
    }

    public function test_guest_and_missing_edition_are_rejected(): void
    {
        $url = self::BASE.'/'.$this->edition().'/articles';
        $this->getJson(self::BASE.'/999999999999/articles')->assertNotFound();
        $this->app['auth']->guard('web')->logout();
        $this->getJson($url)->assertUnauthorized();
        $this->postJson($url.'/assign', ['version' => 1, 'article_ids' => [1]])->assertUnauthorized();
    }

    public function test_published_edition_rejects_writes(): void
    {
        $id = $this->edition();
        $a = $this->article();
        $url = self::BASE.'/'.$id.'/articles';
        DB::table('magazine_editions')->where('id', $id)->update(['status' => 'published', 'published_at' => now()]);
        $this->postJson($url.'/assign', ['version' => 1, 'article_ids' => [$a]])->assertConflict();
        $this->postJson($url.'/automatic/preview')->assertConflict();
        $this->getJson($url)->assertOk()->assertJsonPath('total', 0);
    }

    public function test_outside_period_requires_explicit_confirmation(): void
    {
        $url = self::BASE.'/'.$this->edition(11).'/articles';
        $a = $this->article();
        $this->postJson($url.'/assign', ['version' => 1, 'article_ids' => [$a]])->assertUnprocessable();
        $this->postJson($url.'/assign', ['version' => 1, 'article_ids' => [$a], 'allow_outside_period' => true])->assertOk()->assertJsonPath('data.version', 2);
    }

    public function test_editorial_noop_preserves_version_and_audit(): void
    {
        $id = $this->edition();
        $url = self::BASE.'/'.$id.'/articles';
        $a = $this->article();
        $this->postJson($url.'/assign', ['version' => 1, 'article_ids' => [$a]])->assertOk();
        $before = DB::table('magazine_edition_events')->where('magazine_edition_id', $id)->orderBy('id')->get()->toJson();
        $this->patchJson($url.'/editorial', ['version' => 2, 'ordered_article_ids' => [$a]])->assertOk()->assertJsonPath('data.version', 2);
        $this->assertSame($before, DB::table('magazine_edition_events')->where('magazine_edition_id', $id)->orderBy('id')->get()->toJson());
    }
}
