<?php

namespace Tests\Feature\Magazine;

use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Models\MagazineEdition;
use App\Models\MagazineEditionEvent;
use App\Models\User;
use App\Services\Magazine\MagazineEditorialOrdering;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class MagazineEditorialOrderingTest extends TestCase
{
    private int $category;

    private int $actor;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $actor = User::factory()->create(['is_active' => true]);
        $actor->assignRole(Role::findOrCreate('Admin', 'web'));
        $this->actor = (int) $actor->id;
        $this->travelTo(Carbon::parse('2026-12-15 00:00:00', 'Asia/Dhaka'));
        $this->category = (int) DB::table('categories')->insertGetId(['name' => 'Candidate regression', 'slug' => 'candidate-'.bin2hex(random_bytes(8))]);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        DB::rollBack();
        parent::tearDown();
    }

    private function edition(?MagazineEditionPeriod $period = null, string $status = 'draft'): int
    {
        $period ??= MagazineEditionPeriod::weekly(2026, 50);

        return (int) DB::table('magazine_editions')->insertGetId(MagazineEdition::periodAttributes($period) + [
            'homepage_layout_id' => DB::table('homepage_layouts')->where('key', 'magazine-edition')->value('id'),
            'title' => $period->key,
            'slug' => $period->key,
            'status' => $status,
            'published_at' => $status === 'draft' ? null : '2026-12-01 00:00:00',
        ]);
    }

    private function article(?string $published, array $overrides = [], bool $categorized = true): int
    {
        $id = (int) DB::table('news_posts')->insertGetId($overrides + [
            'user_id' => $this->actor,
            'news_title' => 'Candidate regression',
            'slug' => 'candidate-'.bin2hex(random_bytes(8)),
            'news_description' => 'Fixture body',
            'news_thumbnail' => 'test.jpg',
            'status' => 'published',
            'is_active' => true,
            'published_at' => $published,
        ]);
        if ($categorized) {
            DB::table('category_news_post')->insert(['category_id' => $this->category, 'news_post_id' => $id]);
        }

        return $id;
    }

    /** @return array{int, int, int, int} */
    private function fixture(): array
    {
        $edition = $this->edition();
        $a = $this->article('2026-12-09 00:00:00');
        $b = $this->article('2026-12-10 00:00:00');
        $c = $this->article('2026-12-11 00:00:00');
        foreach ([[$a, 1], [$b, 3], [$c, 4294967295]] as [$id, $position]) {
            DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $edition, 'news_post_id' => $id, 'position' => $position, 'role' => 'standard', 'assigned_by' => $this->actor]);
        }

        return [$edition, $a, $b, $c];
    }

    private function snapshot(int $edition): string
    {
        return json_encode([
            DB::table('magazine_editions')->where('id', $edition)->first(),
            DB::table('magazine_edition_articles')->where('magazine_edition_id', $edition)->orderBy('id')->get(),
            DB::table('magazine_edition_events')->where('magazine_edition_id', $edition)->orderBy('id')->get(),
        ], JSON_THROW_ON_ERROR);
    }

    public function test_reorder_preserves_slots_identity_and_news_at_uint32_boundary(): void
    {
        [$edition, $a, $b, $c] = $this->fixture();
        $before = DB::table('news_posts')->whereIn('id', [$a, $b, $c])->orderBy('id')->get()->toJson();
        $ids = DB::table('magazine_edition_articles')->where('magazine_edition_id', $edition)->orderBy('id')->pluck('id')->all();
        $other = $this->edition(MagazineEditionPeriod::monthly(2026, 12));
        DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $other, 'news_post_id' => $a, 'position' => 1]);
        $otherBefore = $this->snapshot($other);
        $result = (new MagazineEditorialOrdering)->update($edition, 1, $this->actor, [$c, $a, $b], [$c => MagazineArticleRole::Featured]);
        $this->assertSame(2, $result->getAttribute('version'));
        $this->assertSame($ids, DB::table('magazine_edition_articles')->where('magazine_edition_id', $edition)->orderBy('id')->pluck('id')->all());
        $this->assertDatabaseHas('magazine_edition_articles', ['magazine_edition_id' => $edition, 'news_post_id' => $c, 'position' => 1, 'role' => 'featured', 'assigned_by' => $this->actor]);
        $this->assertDatabaseHas('magazine_edition_articles', ['magazine_edition_id' => $edition, 'news_post_id' => $a, 'position' => 3]);
        $this->assertDatabaseHas('magazine_edition_articles', ['magazine_edition_id' => $edition, 'news_post_id' => $b, 'position' => 4294967295]);
        $this->assertSame($before, DB::table('news_posts')->whereIn('id', [$a, $b, $c])->orderBy('id')->get()->toJson());
        $this->assertSame($otherBefore, $this->snapshot($other));
        $event = MagazineEditionEvent::query()->where('magazine_edition_id', $edition)->sole();
        $this->assertSame('update_editorial', $event->getAttribute('action'));
        $this->assertSame($a, (int) $event->getAttribute('before_snapshot')['assignments'][0]['news_post_id']);
        $this->assertSame($c, (int) $event->getAttribute('after_snapshot')['assignments'][0]['news_post_id']);
    }

    public function test_role_only_change_preserves_positions_and_other_rows(): void
    {
        [$edition, $a, $b] = $this->fixture();
        $unchanged = DB::table('magazine_edition_articles')->where('magazine_edition_id', $edition)->where('news_post_id', $a)->first();
        (new MagazineEditorialOrdering)->update($edition, 1, $this->actor, roles: [$b => MagazineArticleRole::Highlighted]);
        $this->assertDatabaseHas('magazine_edition_articles', ['magazine_edition_id' => $edition, 'news_post_id' => $b, 'position' => 3, 'role' => 'highlighted']);
        $this->assertEquals($unchanged, DB::table('magazine_edition_articles')->where('magazine_edition_id', $edition)->where('news_post_id', $a)->first());
    }

    public function test_exact_noop_preserves_all_rows(): void
    {
        [$edition, $a, $b, $c] = $this->fixture();
        $before = $this->snapshot($edition);
        $result = (new MagazineEditorialOrdering)->update($edition, 1, $this->actor, [$a, $b, $c], [$a => MagazineArticleRole::Standard]);
        $this->assertSame(1, $result->getAttribute('version'));
        $this->assertSame($before, $this->snapshot($edition));
    }

    public function test_invalid_lists_and_foreign_roles_preserve_rows(): void
    {
        [$edition, $a, $b, $c] = $this->fixture();
        $foreign = $this->article('2026-12-12 00:00:00');
        $before = $this->snapshot($edition);
        foreach ([[[$a, $b], []], [[$a, $a, $c], []], [[$a, $b, $foreign], []], [[2 => $a, 3 => $b, 4 => $c], []], [null, [$foreign => MagazineArticleRole::Featured]], [null, [$a => 'invalid']]] as [$order, $roles]) {
            try {
                (new MagazineEditorialOrdering)->update($edition, 1, $this->actor, $order, $roles);
                $this->fail('Invalid editorial request accepted.');
            } catch (InvalidArgumentException) {
                $this->assertSame($before, $this->snapshot($edition));
            }
        }
    }

    public function test_stale_noop_is_rejected(): void
    {
        [$edition] = $this->fixture();
        $this->expectException(DomainException::class);
        (new MagazineEditorialOrdering)->update($edition, 2, $this->actor);
    }

    public function test_non_admin_is_rejected(): void
    {
        [$edition] = $this->fixture();
        $this->expectException(InvalidArgumentException::class);
        (new MagazineEditorialOrdering)->update($edition, 1, (int) User::factory()->create(['is_active' => true])->id);
    }

    public function test_published_edition_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineEditorialOrdering)->update($this->edition(status: 'published'), 1, $this->actor);
    }

    public function test_audit_failure_rolls_back_temporary_and_final_positions(): void
    {
        [$edition, $a, $b, $c] = $this->fixture();
        $before = $this->snapshot($edition);
        $dispatcher = MagazineEditionEvent::getEventDispatcher();
        $this->assertNotNull($dispatcher);
        MagazineEditionEvent::setEventDispatcher(clone $dispatcher);
        try {
            MagazineEditionEvent::creating(fn () => false);
            try {
                (new MagazineEditorialOrdering)->update($edition, 1, $this->actor, [$c, $b, $a]);
                $this->fail('Cancelled audit did not abort mutation.');
            } catch (RuntimeException) {
                $this->assertSame($before, $this->snapshot($edition));
            }
        } finally {
            MagazineEditionEvent::setEventDispatcher($dispatcher);
        }
    }
}
