<?php

namespace Tests\Feature\Magazine;

use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use App\Domain\Magazine\MagazineEditionType;
use App\Models\MagazineEdition;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class MagazineDatabaseFoundationTest extends TestCase
{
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

    private function attributes(): array
    {
        return MagazineEdition::periodAttributes(MagazineEditionPeriod::weekly(2026, 53)) + [
            'homepage_layout_id' => DB::table('homepage_layouts')->where('key', 'magazine-edition')->value('id'),
            'title' => 'Regression edition',
            'slug' => 'regression-edition',
        ];
    }

    private function edition(): int
    {
        return (int) DB::table('magazine_editions')->insertGetId($this->attributes());
    }

    private function article(): int
    {
        $user = User::factory()->create();

        return (int) DB::table('news_posts')->insertGetId([
            'user_id' => $user->id,
            'news_title' => 'Magazine regression news',
            'slug' => 'magazine-regression-'.bin2hex(random_bytes(8)),
            'news_description' => 'Regression body',
            'news_thumbnail' => 'test.jpg',
            'status' => 'draft',
        ]);
    }

    private function assignment(int $edition, int $article, int $position = 1): array
    {
        return ['magazine_edition_id' => $edition, 'news_post_id' => $article, 'position' => $position];
    }

    private function rejected(callable $write, array $codes): void
    {
        try {
            $write();
        } catch (QueryException $exception) {
            $this->assertContains((int) ($exception->errorInfo[1] ?? 0), $codes);

            return;
        }

        $this->fail('Database accepted invalid data.');
    }

    public function test_iso_identity_and_model_casts(): void
    {
        $edition = MagazineEdition::query()->findOrFail($this->edition());
        $this->assertSame(MagazineEditionType::Weekly, $edition->edition_type);
        $this->assertSame(MagazineEditionStatus::Draft, $edition->status);
        $this->assertSame(1, $edition->version);
        $this->assertSame('2027-01-03', $edition->period_end->format('Y-m-d'));
        $this->assertSame('magazine-edition', $edition->layout()->firstOrFail()->key);
    }

    public function test_monthly_and_weekly_can_coexist(): void
    {
        $this->edition();
        $data = MagazineEdition::periodAttributes(MagazineEditionPeriod::monthly(2026, 12)) + $this->attributes();
        $data['slug'] = 'regression-monthly';
        DB::table('magazine_editions')->insert($data);
        $this->assertSame(2, DB::table('magazine_editions')->count());
    }

    public function test_duplicate_edition_is_rejected(): void
    {
        $this->edition();
        $data = $this->attributes();
        $data['slug'] = 'other-slug';
        $this->rejected(fn () => DB::table('magazine_editions')->insert($data), [1062]);
    }

    public function test_classic_owner_is_rejected(): void
    {
        $data = $this->attributes();
        $data['homepage_layout_id'] = DB::table('homepage_layouts')->where('key', 'classic-news')->value('id');
        $this->rejected(fn () => DB::table('magazine_editions')->insert($data), [3819, 4025]);
    }

    public function test_false_iso_week_is_rejected(): void
    {
        $data = $this->attributes();
        $data['week'] = 52;
        $data['edition_key'] = 'weekly-2026-w52';
        $this->rejected(fn () => DB::table('magazine_editions')->insert($data), [3819, 4025]);
    }

    public function test_monthly_with_week_is_rejected(): void
    {
        $data = MagazineEdition::periodAttributes(MagazineEditionPeriod::monthly(2026, 12)) + $this->attributes();
        $data['week'] = 1;
        $this->rejected(fn () => DB::table('magazine_editions')->insert($data), [3819, 4025]);
    }

    public function test_published_without_timestamp_is_rejected(): void
    {
        $data = $this->attributes();
        $data['status'] = 'published';
        $this->rejected(fn () => DB::table('magazine_editions')->insert($data), [3819, 4025]);
    }

    public function test_zero_version_is_rejected(): void
    {
        $data = $this->attributes();
        $data['version'] = 0;
        $this->rejected(fn () => DB::table('magazine_editions')->insert($data), [3819, 4025]);
    }

    public function test_duplicate_article_assignment_is_rejected(): void
    {
        $edition = $this->edition();
        $article = $this->article();
        DB::table('magazine_edition_articles')->insert($this->assignment($edition, $article));
        $this->rejected(fn () => DB::table('magazine_edition_articles')->insert($this->assignment($edition, $article, 2)), [1062]);
    }

    public function test_duplicate_position_is_rejected(): void
    {
        $edition = $this->edition();
        DB::table('magazine_edition_articles')->insert($this->assignment($edition, $this->article()));
        $this->rejected(fn () => DB::table('magazine_edition_articles')->insert($this->assignment($edition, $this->article())), [1062]);
    }

    public function test_invalid_role_is_rejected(): void
    {
        $data = $this->assignment($this->edition(), $this->article()) + ['role' => 'invalid'];
        $this->rejected(fn () => DB::table('magazine_edition_articles')->insert($data), [3819, 4025]);
    }

    public function test_news_delete_does_not_become_blocked_by_assignment(): void
    {
        $edition = $this->edition();
        $article = $this->article();
        DB::table('magazine_edition_articles')->insert($this->assignment($edition, $article));
        DB::table('news_posts')->where('id', $article)->delete();
        $this->assertSame(0, DB::table('magazine_edition_articles')->where('magazine_edition_id', $edition)->count());
        $this->assertTrue(DB::table('magazine_editions')->where('id', $edition)->exists());
    }

    public function test_orphan_assignment_is_rejected(): void
    {
        $this->rejected(fn () => DB::table('magazine_edition_articles')->insert($this->assignment(0, $this->article())), [1452]);
    }

    public function test_event_casts_and_version_constraint(): void
    {
        $edition = MagazineEdition::query()->findOrFail($this->edition());
        $data = ['magazine_edition_id' => $edition->id, 'action' => 'create', 'previous_version' => 0, 'new_version' => 1, 'after_snapshot' => '{"status":"draft"}'];
        DB::table('magazine_edition_events')->insert($data);
        $this->assertSame(['status' => 'draft'], $edition->events()->firstOrFail()->after_snapshot);
        $data['new_version'] = 3;
        $this->rejected(fn () => DB::table('magazine_edition_events')->insert($data), [3819, 4025]);
    }
}
