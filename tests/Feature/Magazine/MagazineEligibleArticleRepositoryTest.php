<?php

namespace Tests\Feature\Magazine;

use App\Domain\Magazine\MagazineAssignmentMode;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Models\MagazineEdition;
use App\Models\User;
use App\Services\Magazine\MagazineEligibleArticleRepository;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

final class MagazineEligibleArticleRepositoryTest extends TestCase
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

    public function test_automatic_candidates_obey_half_open_period_and_publication_rules(): void
    {
        $edition = $this->edition();
        $first = $this->article('2026-12-07 00:00:00');
        $last = $this->article('2026-12-13 23:59:59');
        $this->article('2026-12-06 23:59:59');
        $this->article('2026-12-14 00:00:00');
        $this->article(null);
        $this->article('2026-12-09 00:00:00', ['status' => 'draft']);
        $this->article('2026-12-09 00:00:00', ['is_active' => false]);
        $this->article('2026-12-09 00:00:00', ['scheduled_at' => '2026-12-16 00:00:00']);
        $this->article('2026-12-09 00:00:00', categorized: false);
        $result = (new MagazineEligibleArticleRepository)->paginate($edition, $this->reference(), categoryId: $this->category);
        $this->assertSame([$last, $first], $result->getCollection()->pluck('id')->all());
        $this->assertSame(2, $result->total());
    }

    public function test_manual_outside_period_never_includes_future_publications(): void
    {
        $edition = $this->edition();
        $outside = $this->article('2026-12-06 00:00:00');
        $inside = $this->article('2026-12-09 00:00:00');
        $this->article('2026-12-16 00:00:00');
        $repo = new MagazineEligibleArticleRepository;
        $this->assertSame([$inside], $repo->paginate($edition, $this->reference(), MagazineAssignmentMode::Manual, categoryId: $this->category)->getCollection()->pluck('id')->all());
        $this->assertSame([$inside, $outside], $repo->paginate($edition, $this->reference(), MagazineAssignmentMode::Manual, true, categoryId: $this->category)->getCollection()->pluck('id')->all());
    }

    public function test_assignment_exclusion_is_edition_scoped_and_read_only(): void
    {
        $edition = $this->edition();
        $other = $this->edition(MagazineEditionPeriod::monthly(2026, 12));
        $article = $this->article('2026-12-09 00:00:00');
        DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $edition, 'news_post_id' => $article, 'position' => 1]);
        $before = DB::table('magazine_edition_articles')->get()->toJson();
        $news = DB::table('news_posts')->where('id', $article)->first();
        $repo = new MagazineEligibleArticleRepository;
        $this->assertSame(0, $repo->paginate($edition, $this->reference(), categoryId: $this->category)->total());
        $this->assertSame([$article], $repo->paginate($other, $this->reference(), categoryId: $this->category)->getCollection()->pluck('id')->all());
        $this->assertSame($before, DB::table('magazine_edition_articles')->get()->toJson());
        $this->assertEquals($news, DB::table('news_posts')->where('id', $article)->first());
        $this->assertSame(0, DB::table('magazine_edition_events')->count());
    }

    public function test_literal_search_and_stable_pagination(): void
    {
        $edition = $this->edition();
        $first = $this->article('2026-12-09 00:00:00', ['news_title' => 'Literal 50%_!']);
        $second = $this->article('2026-12-09 00:00:00', ['news_title' => 'Literal 50%_!']);
        $this->article('2026-12-10 00:00:00', ['news_title' => 'Literal 50abc']);
        $repo = new MagazineEligibleArticleRepository;
        $this->assertSame([$second], $repo->paginate($edition, $this->reference(), search: '50%_!', categoryId: $this->category, perPage: 1)->getCollection()->pluck('id')->all());
        $this->assertSame([$first], $repo->paginate($edition, $this->reference(), search: '50%_!', categoryId: $this->category, perPage: 1, page: 2)->getCollection()->pluck('id')->all());
    }

    public function test_published_edition_is_not_editable(): void
    {
        $edition = $this->edition(status: 'published');
        $this->expectException(InvalidArgumentException::class);
        (new MagazineEligibleArticleRepository)->paginate($edition, $this->reference());
    }

    public function test_automatic_override_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineEligibleArticleRepository)->paginate($this->edition(), $this->reference(), allowOutsidePeriod: true);
    }

    public function test_invalid_pagination_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineEligibleArticleRepository)->paginate($this->edition(), $this->reference(), perPage: 101);
    }

    public function test_missing_edition_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineEligibleArticleRepository)->paginate(1, $this->reference());
    }
}
