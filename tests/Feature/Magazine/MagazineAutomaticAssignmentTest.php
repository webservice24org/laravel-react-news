<?php

namespace Tests\Feature\Magazine;

use App\Domain\Magazine\MagazineArticleAssignment;
use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Models\MagazineEdition;
use App\Models\MagazineEditionEvent;
use App\Models\User;
use App\Services\Magazine\MagazineAutomaticAssignment;
use App\Services\Magazine\MagazineAutomaticSelection;
use DateTimeImmutable;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class MagazineAutomaticAssignmentTest extends TestCase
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

    private function reference(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-15T00:00:00+06:00');
    }

    private function snapshot(): string
    {
        return json_encode([
            DB::table('magazine_editions')->orderBy('id')->get(),
            DB::table('magazine_edition_articles')->orderBy('id')->get(),
            DB::table('magazine_edition_events')->orderBy('id')->get(),
            DB::table('news_posts')->orderBy('id')->get(),
        ], JSON_THROW_ON_ERROR);
    }

    public function test_confirmed_selection_appends_and_preserves_other_editions(): void
    {
        $edition = $this->edition();
        $other = $this->edition(MagazineEditionPeriod::monthly(2026, 12));
        $a = $this->article('2026-12-09 00:00:00');
        $b = $this->article('2026-12-10 00:00:00');
        $c = $this->article('2026-12-10 00:00:00');
        $this->article('2026-12-11 00:00:00', categorized: false);
        DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $edition, 'news_post_id' => $a, 'position' => 7, 'role' => 'featured']);
        DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $other, 'news_post_id' => $c, 'position' => 1]);
        $news = DB::table('news_posts')->orderBy('id')->get()->toJson();
        $preview = (new MagazineAutomaticSelection)->preview($edition, $this->reference(), 2, $this->category);
        $ids = array_map(fn (MagazineArticleAssignment $assignment): int => $assignment->newsPostId, $preview['additions']);
        $this->assertSame([$c, $b], $ids);
        $result = (new MagazineAutomaticAssignment)->commit($edition, 1, $this->actor, $ids, $preview['existing'], $this->reference(), 2, $this->category);
        $this->assertSame(2, $result->getAttribute('version'));
        $this->assertDatabaseHas('magazine_edition_articles', ['magazine_edition_id' => $edition, 'news_post_id' => $a, 'position' => 7, 'role' => 'featured']);
        $this->assertDatabaseHas('magazine_edition_articles', ['magazine_edition_id' => $edition, 'news_post_id' => $c, 'position' => 8, 'role' => 'standard']);
        $this->assertDatabaseHas('magazine_edition_articles', ['magazine_edition_id' => $edition, 'news_post_id' => $b, 'position' => 9, 'role' => 'standard']);
        $this->assertDatabaseHas('magazine_edition_articles', ['magazine_edition_id' => $other, 'news_post_id' => $c, 'position' => 1]);
        $this->assertSame($news, DB::table('news_posts')->orderBy('id')->get()->toJson());
        $this->assertDatabaseHas('magazine_edition_events', ['magazine_edition_id' => $edition, 'action' => 'assign_automatic_articles', 'previous_version' => 1, 'new_version' => 2]);
    }

    public function test_changed_candidate_rejects_entire_confirmation(): void
    {
        $edition = $this->edition();
        $a = $this->article('2026-12-09 00:00:00');
        $this->article('2026-12-10 00:00:00');
        $before = $this->snapshot();
        try {
            (new MagazineAutomaticAssignment)->commit($edition, 1, $this->actor, [$a], [], $this->reference(), 1, $this->category);
            $this->fail('Changed selection accepted.');
        } catch (DomainException) {
            $this->assertSame($before, $this->snapshot());
        }
    }

    public function test_empty_confirmation_is_exact_noop(): void
    {
        $edition = $this->edition();
        $this->article('2026-12-14 00:00:00');
        $before = $this->snapshot();
        $result = (new MagazineAutomaticAssignment)->commit($edition, 1, $this->actor, [], [], $this->reference(), 20, $this->category);
        $this->assertSame(1, $result->getAttribute('version'));
        $this->assertSame($before, $this->snapshot());
    }

    public function test_stale_empty_confirmation_is_rejected(): void
    {
        $edition = $this->edition();
        $this->expectException(DomainException::class);
        (new MagazineAutomaticAssignment)->commit($edition, 2, $this->actor, [], [], $this->reference(), 20, $this->category);
    }

    public function test_non_admin_is_rejected(): void
    {
        $edition = $this->edition();
        $this->expectException(InvalidArgumentException::class);
        (new MagazineAutomaticAssignment)->commit($edition, 1, (int) User::factory()->create(['is_active' => true])->id, [], [], $this->reference(), 20, $this->category);
    }

    public function test_published_edition_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineAutomaticAssignment)->commit($this->edition(status: 'published'), 1, $this->actor, [], [], $this->reference(), 20, $this->category);
    }

    public function test_audit_failure_rolls_back_assignment(): void
    {
        $edition = $this->edition();
        $a = $this->article('2026-12-09 00:00:00');
        $before = $this->snapshot();
        $dispatcher = MagazineEditionEvent::getEventDispatcher();
        $this->assertNotNull($dispatcher);
        MagazineEditionEvent::setEventDispatcher(clone $dispatcher);
        try {
            MagazineEditionEvent::creating(fn () => false);
            try {
                (new MagazineAutomaticAssignment)->commit($edition, 1, $this->actor, [$a], [], $this->reference(), 20, $this->category);
                $this->fail('Cancelled audit accepted.');
            } catch (RuntimeException) {
                $this->assertSame($before, $this->snapshot());
            }
        } finally {
            MagazineEditionEvent::setEventDispatcher($dispatcher);
        }
    }

    public function test_category_removal_invalidates_preview(): void
    {
        $edition = $this->edition();
        $a = $this->article('2026-12-09 00:00:00');
        DB::table('category_news_post')->where('category_id', $this->category)->where('news_post_id', $a)->delete();
        $before = $this->snapshot();
        try {
            (new MagazineAutomaticAssignment)->commit($edition, 1, $this->actor, [$a], [], $this->reference(), 20, $this->category);
            $this->fail('Removed category membership accepted.');
        } catch (DomainException) {
            $this->assertSame($before, $this->snapshot());
        }
    }

    public function test_duplicate_category_pairs_do_not_duplicate_candidates(): void
    {
        $edition = $this->edition();
        $a = $this->article('2026-12-09 00:00:00');
        DB::table('category_news_post')->insert(['category_id' => $this->category, 'news_post_id' => $a]);
        $preview = (new MagazineAutomaticSelection)->preview($edition, $this->reference(), 20, $this->category);
        $this->assertSame(1, $preview['eligible']);
        $this->assertCount(1, $preview['additions']);
        (new MagazineAutomaticAssignment)->commit($edition, 1, $this->actor, [$a], $preview['existing'], $this->reference(), 20, $this->category);
        $this->assertSame(1, DB::table('magazine_edition_articles')->where('magazine_edition_id', $edition)->count());
    }

    public function test_existing_snapshot_drift_without_version_change_is_rejected(): void
    {
        $edition = $this->edition();
        $a = $this->article('2026-12-09 00:00:00');
        $b = $this->article('2026-12-10 00:00:00');
        DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $edition, 'news_post_id' => $a, 'position' => 7]);
        $preview = (new MagazineAutomaticSelection)->preview($edition, $this->reference(), 20, $this->category);
        DB::table('magazine_edition_articles')->where('magazine_edition_id', $edition)->where('news_post_id', $a)->update(['position' => 8]);
        $before = $this->snapshot();
        try {
            (new MagazineAutomaticAssignment)->commit($edition, 1, $this->actor, [$b], $preview['existing'], $this->reference(), 20, $this->category);
            $this->fail('Existing assignment drift accepted.');
        } catch (DomainException) {
            $this->assertSame($before, $this->snapshot());
        }
    }

    public function test_invalid_confirmation_lists_are_rejected(): void
    {
        $edition = $this->edition();
        $a = $this->article('2026-12-09 00:00:00');
        $before = $this->snapshot();
        foreach ([[[$a, $a], []], [[2 => $a], []], [[(string) $a], []], [[$a], ['invalid']]] as [$ids, $existing]) {
            try {
                (new MagazineAutomaticAssignment)->commit($edition, 1, $this->actor, $ids, $existing, $this->reference(), 20, $this->category);
                $this->fail('Invalid confirmation accepted.');
            } catch (InvalidArgumentException) {
                $this->assertSame($before, $this->snapshot());
            }
        }
    }

    public function test_ineligible_article_after_preview_is_rejected(): void
    {
        $edition = $this->edition();
        $a = $this->article('2026-12-09 00:00:00');
        $preview = (new MagazineAutomaticSelection)->preview($edition, $this->reference(), 20, $this->category);
        $this->assertSame($a, $preview['additions'][0]->newsPostId);
        DB::table('news_posts')->where('id', $a)->update(['is_active' => false]);
        $before = $this->snapshot();
        try {
            (new MagazineAutomaticAssignment)->commit($edition, 1, $this->actor, [$a], $preview['existing'], $this->reference(), 20, $this->category);
            $this->fail('Ineligible article accepted.');
        } catch (DomainException) {
            $this->assertSame($before, $this->snapshot());
        }
    }

    public function test_future_reference_is_rejected(): void
    {
        $edition = $this->edition();
        $before = $this->snapshot();
        try {
            (new MagazineAutomaticAssignment)->commit($edition, 1, $this->actor, [], [], $this->reference()->modify('+1 day'), 20, $this->category);
            $this->fail('Future reference accepted.');
        } catch (InvalidArgumentException) {
            $this->assertSame($before, $this->snapshot());
        }
    }

    public function test_position_overflow_preserves_all_rows(): void
    {
        $edition = $this->edition();
        $a = $this->article('2026-12-09 00:00:00');
        $b = $this->article('2026-12-10 00:00:00');
        DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $edition, 'news_post_id' => $a, 'position' => 4294967295]);
        $before = $this->snapshot();
        try {
            (new MagazineAutomaticAssignment)->commit($edition, 1, $this->actor, [$b], [new MagazineArticleAssignment($a, MagazineArticleRole::Standard, 4294967295)], $this->reference(), 20, $this->category);
            $this->fail('Position overflow accepted.');
        } catch (InvalidArgumentException) {
            $this->assertSame($before, $this->snapshot());
        }
    }
}
