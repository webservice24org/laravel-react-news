<?php

namespace Tests\Feature\Magazine;

use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Models\MagazineEdition;
use App\Models\User;
use App\Services\Magazine\MagazineAutomaticSelection;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

final class MagazineAutomaticSelectionTest extends TestCase
{
    private int $category;

    private int $actor;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $this->actor = (int) User::factory()->create()->id;
        $this->category = (int) DB::table('categories')->insertGetId(['name' => 'Candidate regression', 'slug' => 'candidate-'.bin2hex(random_bytes(8))]);
    }

    protected function tearDown(): void
    {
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

    public function test_preview_is_deterministic_and_bounded(): void
    {
        $edition = $this->edition();
        $first = $this->article('2026-12-09 00:00:00');
        $second = $this->article('2026-12-09 00:00:00');
        $this->article('2026-12-10 00:00:00', categorized: false);
        $planner = new MagazineAutomaticSelection;
        $result = $planner->preview($edition, $this->reference(), 1, $this->category);
        $this->assertSame(2, $result['eligible']);
        $this->assertSame($second, $result['additions'][0]->newsPostId);
        $this->assertSame(1, $result['additions'][0]->position);
        $this->assertSame(MagazineArticleRole::Standard, $result['additions'][0]->role);
        $this->assertSame(1, $result['version']);
        $this->assertEquals($result, $planner->preview($edition, $this->reference(), 1, $this->category));
        $this->assertSame($first, $planner->preview($edition, $this->reference(), 2, $this->category)['additions'][1]->newsPostId);
    }

    public function test_preview_preserves_existing_curation_and_rows(): void
    {
        $edition = $this->edition();
        $old = $this->article('2026-12-09 00:00:00');
        $new = $this->article('2026-12-10 00:00:00');
        DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $edition, 'news_post_id' => $old, 'position' => 7, 'role' => 'featured']);
        $before = DB::table('magazine_edition_articles')->get()->toJson();
        $editionBefore = DB::table('magazine_editions')->where('id', $edition)->first();
        $newsBefore = DB::table('news_posts')->whereIn('id', [$old, $new])->orderBy('id')->get()->toJson();
        $result = (new MagazineAutomaticSelection)->preview($edition, $this->reference(), categoryId: $this->category);
        $this->assertSame($old, $result['existing'][0]->newsPostId);
        $this->assertSame(MagazineArticleRole::Featured, $result['existing'][0]->role);
        $this->assertSame(7, $result['existing'][0]->position);
        $this->assertSame($new, $result['additions'][0]->newsPostId);
        $this->assertSame(8, $result['additions'][0]->position);
        $this->assertSame(2, $result['finalCount']);
        $this->assertSame($before, DB::table('magazine_edition_articles')->get()->toJson());
        $this->assertEquals($editionBefore, DB::table('magazine_editions')->where('id', $edition)->first());
        $this->assertSame($newsBefore, DB::table('news_posts')->whereIn('id', [$old, $new])->orderBy('id')->get()->toJson());
        $this->assertSame(0, DB::table('magazine_edition_events')->count());
    }

    public function test_empty_preview_is_safe(): void
    {
        $edition = $this->edition();
        $this->article('2026-12-14 00:00:00');
        $result = (new MagazineAutomaticSelection)->preview($edition, $this->reference(), categoryId: $this->category);
        $this->assertSame([], $result['additions']);
        $this->assertSame(0, $result['eligible']);
        $this->assertSame(0, $result['finalCount']);
    }

    public function test_position_overflow_is_rejected(): void
    {
        $edition = $this->edition();
        $old = $this->article('2026-12-09 00:00:00');
        $this->article('2026-12-10 00:00:00');
        DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $edition, 'news_post_id' => $old, 'position' => 4294967295]);
        $this->expectException(InvalidArgumentException::class);
        (new MagazineAutomaticSelection)->preview($edition, $this->reference(), categoryId: $this->category);
    }

    public function test_invalid_limit_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineAutomaticSelection)->preview($this->edition(), $this->reference(), 101);
    }

    public function test_published_edition_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineAutomaticSelection)->preview($this->edition(status: 'published'), $this->reference());
    }
}
