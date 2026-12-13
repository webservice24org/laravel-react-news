<?php

namespace Tests\Feature\Magazine;

use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Models\MagazineEdition;
use App\Models\User;
use App\Services\Magazine\MagazineManualAssignment;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class MagazineManualAssignmentTest extends TestCase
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

    public function test_batch_assignment_and_scoped_removal_preserve_news(): void
    {
        $edition = $this->edition();
        $other = $this->edition(MagazineEditionPeriod::monthly(2026, 12));
        $a = $this->article('2026-12-09 00:00:00');
        $b = $this->article('2026-12-10 00:00:00');
        DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $other, 'news_post_id' => $a, 'position' => 1]);
        $before = DB::table('news_posts')->whereIn('id', [$a, $b])->orderBy('id')->get()->toJson();
        $service = new MagazineManualAssignment;
        $this->assertSame(2, $service->assign($edition, 1, $this->actor, [$b, $a], MagazineArticleRole::Featured)->getAttribute('version'));
        $this->assertSame(3, $service->remove($edition, 2, $this->actor, [$b])->getAttribute('version'));
        $this->assertDatabaseHas('magazine_edition_articles', ['magazine_edition_id' => $edition, 'news_post_id' => $a, 'position' => 2, 'role' => 'featured', 'assigned_by' => $this->actor]);
        $this->assertDatabaseHas('magazine_edition_articles', ['magazine_edition_id' => $other, 'news_post_id' => $a]);
        $this->assertDatabaseMissing('magazine_edition_articles', ['magazine_edition_id' => $edition, 'news_post_id' => $b]);
        $this->assertSame($before, DB::table('news_posts')->whereIn('id', [$a, $b])->orderBy('id')->get()->toJson());
        $this->assertDatabaseHas('magazine_edition_events', ['magazine_edition_id' => $edition, 'action' => 'assign_articles', 'previous_version' => 1, 'new_version' => 2]);
        $this->assertDatabaseHas('magazine_edition_events', ['magazine_edition_id' => $edition, 'action' => 'remove_articles', 'previous_version' => 2, 'new_version' => 3]);
    }

    public function test_outside_period_requires_explicit_confirmation(): void
    {
        $edition = $this->edition();
        $article = $this->article('2026-12-06 00:00:00');
        $service = new MagazineManualAssignment;
        try {
            $service->assign($edition, 1, $this->actor, [$article]);
            $this->fail('Outside-period assignment accepted.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, DB::table('magazine_edition_articles')->count());
        }
        $this->assertSame(2, $service->assign($edition, 1, $this->actor, [$article], allowOutsidePeriod: true)->getAttribute('version'));
    }

    public function test_ineligible_batch_is_atomic(): void
    {
        $edition = $this->edition();
        $a = $this->article('2026-12-09 00:00:00');
        $b = $this->article('2026-12-10 00:00:00', ['status' => 'draft']);
        try {
            (new MagazineManualAssignment)->assign($edition, 1, $this->actor, [$a, $b]);
            $this->fail('Ineligible article accepted.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, DB::table('magazine_edition_articles')->count());
            $this->assertSame(0, DB::table('magazine_edition_events')->count());
            $this->assertDatabaseHas('magazine_editions', ['id' => $edition, 'version' => 1]);
        }
    }

    public function test_non_admin_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineManualAssignment)->assign($this->edition(), 1, (int) User::factory()->create(['is_active' => true])->id, [$this->article('2026-12-09 00:00:00')]);
    }

    public function test_stale_version_is_rejected(): void
    {
        $this->expectException(DomainException::class);
        (new MagazineManualAssignment)->assign($this->edition(), 2, $this->actor, [$this->article('2026-12-09 00:00:00')]);
    }

    public function test_duplicate_request_is_rejected(): void
    {
        $article = $this->article('2026-12-09 00:00:00');
        $this->expectException(InvalidArgumentException::class);
        (new MagazineManualAssignment)->assign($this->edition(), 1, $this->actor, [$article, $article]);
    }

    public function test_published_edition_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineManualAssignment)->assign($this->edition(status: 'published'), 1, $this->actor, [$this->article('2026-12-09 00:00:00')]);
    }

    public function test_foreign_removal_is_rejected(): void
    {
        $edition = $this->edition();
        $other = $this->edition(MagazineEditionPeriod::monthly(2026, 12));
        $article = $this->article('2026-12-09 00:00:00');
        DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $other, 'news_post_id' => $article, 'position' => 1]);
        try {
            (new MagazineManualAssignment)->remove($edition, 1, $this->actor, [$article]);
            $this->fail('Foreign assignment removed.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseHas('magazine_edition_articles', ['magazine_edition_id' => $other, 'news_post_id' => $article]);
            $this->assertDatabaseHas('magazine_editions', ['id' => $edition, 'version' => 1]);
        }
    }
}
