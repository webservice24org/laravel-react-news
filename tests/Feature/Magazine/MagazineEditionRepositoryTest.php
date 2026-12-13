<?php

namespace Tests\Feature\Magazine;

use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use App\Domain\Magazine\MagazineEditionType;
use App\Models\MagazineEdition;
use App\Services\Magazine\MagazineEditionRepository;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

final class MagazineEditionRepositoryTest extends TestCase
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

    private function add(MagazineEditionPeriod $period, string $status = 'draft'): int
    {
        return (int) DB::table('magazine_editions')->insertGetId(MagazineEdition::periodAttributes($period) + [
            'homepage_layout_id' => DB::table('homepage_layouts')->where('key', 'magazine-edition')->value('id'),
            'title' => $period->key,
            'slug' => $period->key,
            'status' => $status,
            'published_at' => $status === 'draft' ? null : '2026-12-01 00:00:00',
            'archived_at' => $status === 'archived' ? '2026-12-02 00:00:00' : null,
        ]);
    }

    public function test_empty_queries_do_not_create_drafts(): void
    {
        $repo = new MagazineEditionRepository;
        $this->assertNull($repo->findPeriod(MagazineEditionPeriod::weekly(2026, 53)));
        $this->assertNull($repo->findById(0));
        $this->assertSame(0, $repo->paginate()->total());
        $this->assertSame(0, DB::table('magazine_editions')->count());
        $this->assertSame(0, DB::table('magazine_edition_events')->count());
    }

    public function test_period_and_id_lookup_return_same_owned_record(): void
    {
        $period = MagazineEditionPeriod::weekly(2026, 53);
        $id = $this->add($period);
        $repo = new MagazineEditionRepository;
        $this->assertSame($id, $repo->findPeriod($period)?->id);
        $this->assertSame($id, $repo->findById($id)?->id);
        $this->assertSame('magazine-edition', $repo->findById($id)?->layout()->firstOrFail()->key);
    }

    public function test_calendar_month_overlap_includes_cross_year_week(): void
    {
        $id = $this->add(MagazineEditionPeriod::weekly(2026, 53));
        $next = $this->add(MagazineEditionPeriod::weekly(2027, 1));
        $repo = new MagazineEditionRepository;
        $this->assertSame([$id], $repo->paginate(calendarYear: 2026, calendarMonth: 12)->getCollection()->pluck('id')->all());
        $this->assertSame([$next, $id], $repo->paginate(calendarYear: 2027, calendarMonth: 1)->getCollection()->pluck('id')->all());
        $this->assertSame(0, $repo->paginate(calendarYear: 2027, calendarMonth: 2)->total());
    }

    public function test_iso_year_is_distinct_from_calendar_overlap_year(): void
    {
        $id = $this->add(MagazineEditionPeriod::weekly(2026, 53));
        $repo = new MagazineEditionRepository;
        $this->assertSame([$id], $repo->paginate(type: MagazineEditionType::Weekly, year: 2026, week: 53)->getCollection()->pluck('id')->all());
        $this->assertSame(0, $repo->paginate(type: MagazineEditionType::Weekly, year: 2027)->total());
    }

    public function test_type_and_status_filters_are_combined(): void
    {
        $this->add(MagazineEditionPeriod::weekly(2026, 50));
        $id = $this->add(MagazineEditionPeriod::monthly(2026, 12), 'published');
        $this->add(MagazineEditionPeriod::monthly(2026, 11), 'archived');
        $repo = new MagazineEditionRepository;
        $this->assertSame([$id], $repo->paginate(type: MagazineEditionType::Monthly, status: MagazineEditionStatus::Published)->getCollection()->pluck('id')->all());
        $this->assertSame(1, $repo->paginate(status: MagazineEditionStatus::Archived)->total());
    }

    public function test_pagination_has_stable_tie_breaker(): void
    {
        $first = $this->add(MagazineEditionPeriod::monthly(2026, 6));
        $second = $this->add(MagazineEditionPeriod::weekly(2026, 23));
        $repo = new MagazineEditionRepository;
        $this->assertSame([$second], $repo->paginate(perPage: 1)->getCollection()->pluck('id')->all());
        $this->assertSame([$first], $repo->paginate(perPage: 1, page: 2)->getCollection()->pluck('id')->all());
    }

    public function test_invalid_week_filter_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineEditionRepository)->paginate(type: MagazineEditionType::Weekly, year: 2027, week: 53);
    }

    public function test_incomplete_month_filter_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineEditionRepository)->paginate(calendarMonth: 12);
    }

    public function test_unbounded_pagination_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineEditionRepository)->paginate(perPage: 101);
    }
}
