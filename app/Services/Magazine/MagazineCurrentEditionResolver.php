<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use App\Domain\Magazine\MagazineEditionType;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Current-period candidate selection only; no fallback, rendering or writes. */
final class MagazineCurrentEditionResolver
{
    public function __construct(private readonly MagazinePublicEditionReader $reader) {}

    public function currentPeriod(MagazineEditionType $type, DateTimeImmutable $asOf): ?MagazineEditionPeriod
    {
        $local = $asOf->setTimezone(new DateTimeZone('Asia/Dhaka'));
        try {
            return match ($type) {
                MagazineEditionType::Weekly => MagazineEditionPeriod::weekly((int) $local->format('o'), (int) $local->format('W')),
                MagazineEditionType::Monthly => MagazineEditionPeriod::monthly((int) $local->format('Y'), (int) $local->format('n')),
            };
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * The clock and edition type must be chosen by the trusted server caller.
     * This returns metadata candidates, not proof of article or cover eligibility.
     *
     * @return array{id: int, edition_type: string, edition_key: string, period_start: string, period_end: string, title: string, slug: string, published_at: string}|null
     */
    public function resolve(MagazineEditionType $type, DateTimeImmutable $asOf): ?array
    {
        $period = $this->currentPeriod($type, $asOf);
        if ($period === null) {
            return null;
        }
        $row = DB::table('magazine_editions as e')
            ->useWritePdo()
            ->join('homepage_layouts as l', 'l.id', '=', 'e.homepage_layout_id')
            ->where('l.key', 'magazine-edition')
            ->where('e.edition_type', $type->value)
            ->where('e.edition_key', $period->key)
            ->where('e.period_start', $period->start->format('Y-m-d'))
            ->where('e.period_end', $period->endDate())
            ->where('e.status', MagazineEditionStatus::Published->value)
            ->whereNull('e.archived_at')
            ->where('e.published_at', '<=', $asOf->setTimezone(new DateTimeZone('Asia/Dhaka'))->format('Y-m-d H:i:s'))
            ->first(['e.id', 'e.edition_type', 'e.edition_key', 'e.year', 'e.month', 'e.week', 'e.period_start', 'e.period_end', 'e.title', 'e.slug', 'e.status', 'e.version', 'e.published_at', 'e.archived_at', 'l.key as layout_key']);

        return $row === null ? null : $this->projectCurrent((array) $row, $type, $asOf);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{id: int, edition_type: string, edition_key: string, period_start: string, period_end: string, title: string, slug: string, published_at: string}|null
     */
    public function projectCurrent(array $row, MagazineEditionType $type, DateTimeImmutable $asOf): ?array
    {
        $period = $this->currentPeriod($type, $asOf);
        if ($period === null || ! $period->contains($asOf)) {
            return null;
        }
        $candidate = $this->reader->project($row, $asOf);
        if ($candidate === null || $candidate['edition_type'] !== $type->value || $candidate['edition_key'] !== $period->key || $candidate['period_start'] !== $period->start->format('Y-m-d') || $candidate['period_end'] !== $period->endDate()) {
            return null;
        }

        return $candidate;
    }
}
