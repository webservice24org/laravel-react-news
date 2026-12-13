<?php

namespace Tests\Unit\Magazine;

use App\Domain\Magazine\MagazineEditionCalendar;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionType;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MagazineEditionCalendarTest extends TestCase
{
    public function test_iso_week_50_starts_december_7(): void
    {
        $period = MagazineEditionPeriod::weekly(2026, 50);
        $this->assertSame('weekly-2026-w50', $period->key);
        $this->assertSame('2026-12-07', $period->start->format('Y-m-d'));
        $this->assertSame('2026-12-13', $period->endDate());
        $this->assertSame(MagazineEditionType::Weekly, $period->type);
    }

    public function test_iso_week_53_crosses_year_boundary(): void
    {
        $period = MagazineEditionPeriod::weekly(2026, 53);
        $this->assertSame('2026-12-28', $period->start->format('Y-m-d'));
        $this->assertSame('2027-01-03', $period->endDate());
        $this->assertSame(2026, $period->year);
        $this->assertSame(12, $period->month);
    }

    public function test_iso_week_one_can_start_in_previous_calendar_year(): void
    {
        $period = MagazineEditionPeriod::weekly(2026, 1);
        $this->assertSame('2025-12-29', $period->start->format('Y-m-d'));
        $this->assertSame(2026, $period->year);
        $this->assertSame(12, $period->month);
    }

    public function test_nonexistent_week_53_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        MagazineEditionPeriod::weekly(2027, 53);
    }

    public function test_week_zero_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        MagazineEditionPeriod::weekly(2026, 0);
    }

    public function test_monthly_leap_year_and_non_leap_year(): void
    {
        $leap = MagazineEditionPeriod::monthly(2028, 2);
        $this->assertSame('2028-02-29', $leap->endDate());
        $this->assertSame('monthly-2028-02', $leap->key);
        $this->assertNull($leap->week);
        $this->assertSame('2027-02-28', MagazineEditionPeriod::monthly(2027, 2)->endDate());
    }

    public function test_invalid_month_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        MagazineEditionPeriod::monthly(2026, 13);
    }

    public function test_invalid_year_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        MagazineEditionPeriod::monthly(1899, 12);
    }

    public function test_period_uses_half_open_dhaka_boundaries(): void
    {
        $period = MagazineEditionPeriod::weekly(2026, 50);
        $this->assertFalse($period->contains(new DateTimeImmutable('2026-12-06T17:59:59Z')));
        $this->assertTrue($period->contains(new DateTimeImmutable('2026-12-06T18:00:00Z')));
        $this->assertTrue($period->contains(new DateTimeImmutable('2026-12-13T17:59:59Z')));
        $this->assertFalse($period->contains(new DateTimeImmutable('2026-12-13T18:00:00Z')));
    }

    public function test_current_draft_candidates_use_iso_year_and_local_calendar_month(): void
    {
        $calendar = new MagazineEditionCalendar;
        $now = new DateTimeImmutable('2026-12-31T18:00:00Z');
        $first = $calendar->currentDraftCandidates($now);
        $second = $calendar->currentDraftCandidates($now);
        $this->assertSame(['weekly-2026-w53', 'monthly-2027-01'], array_column($first, 'key'));
        $this->assertSame(array_column($first, 'key'), array_column($second, 'key'));
    }
}
