<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use App\Domain\Magazine\MagazineEditionType;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Metadata-level selection only; never activates a layout or renders content. */
final class MagazinePublicEditionResolver
{
    public function __construct(
        private readonly MagazineCurrentEditionResolver $current,
        private readonly MagazinePublicEditionReader $reader,
    ) {}

    /**
     * The edition type and clock must originate from trusted server callers.
     * One ordered query gives current and earlier candidates from one statement.
     *
     * @return array{source: 'current'|'latest'|'classic', edition: array{id: int, edition_type: string, edition_key: string, period_start: string, period_end: string, title: string, slug: string, published_at: string}|null}
     */
    public function resolve(MagazineEditionType $type, DateTimeImmutable $asOf): array
    {
        $period = $this->current->currentPeriod($type, $asOf);
        if ($period === null) {
            return ['source' => 'classic', 'edition' => null];
        }

        return $this->selectOrdered($this->query($type, $asOf, $period)->cursor(), $type, $asOf);
    }

    private function query(MagazineEditionType $type, DateTimeImmutable $asOf, MagazineEditionPeriod $period): Builder
    {
        return DB::table('magazine_editions as e')
            ->useWritePdo()
            ->join('homepage_layouts as l', 'l.id', '=', 'e.homepage_layout_id')
            ->where('l.key', 'magazine-edition')
            ->where('e.edition_type', $type->value)
            ->where('e.status', MagazineEditionStatus::Published->value)
            ->whereNull('e.archived_at')
            ->where('e.period_start', '<=', $period->start->format('Y-m-d'))
            ->where('e.published_at', '<=', $asOf->setTimezone(new DateTimeZone('Asia/Dhaka'))->format('Y-m-d H:i:s'))
            ->orderByDesc('e.period_start')
            ->orderByDesc('e.published_at')
            ->orderByDesc('e.id')
            ->select(['e.id', 'e.edition_type', 'e.edition_key', 'e.year', 'e.month', 'e.week', 'e.period_start', 'e.period_end', 'e.title', 'e.slug', 'e.status', 'e.version', 'e.published_at', 'e.archived_at', 'l.key as layout_key']);
    }

    /**
     * Materialize metadata before reading editorial data on the same connection.
     *
     * @return iterable<array{source: 'current'|'latest', edition: array{id: int, edition_type: string, edition_key: string, period_start: string, period_end: string, title: string, slug: string, published_at: string}}>
     */
    public function candidates(MagazineEditionType $type, DateTimeImmutable $asOf): iterable
    {
        $period = $this->current->currentPeriod($type, $asOf);
        if ($period === null) {
            return;
        }

        yield from $this->projectOrdered($this->query($type, $asOf, $period)->get(), $type, $asOf);
    }

    /**
     * Internal SQL snapshots ordered by period_start DESC, published_at DESC, id DESC.
     * Skip malformed candidates; do not repair or expose them. Never use request data.
     *
     * @param  iterable<array<string, mixed>|stdClass>  $rows
     * @return array{source: 'current'|'latest'|'classic', edition: array{id: int, edition_type: string, edition_key: string, period_start: string, period_end: string, title: string, slug: string, published_at: string}|null}
     */
    public function selectOrdered(iterable $rows, MagazineEditionType $type, DateTimeImmutable $asOf): array
    {
        foreach ($this->projectOrdered($rows, $type, $asOf) as $candidate) {
            return $candidate;
        }

        return ['source' => 'classic', 'edition' => null];
    }

    /**
     * @param  iterable<array<string, mixed>|stdClass>  $rows
     * @return iterable<array{source: 'current'|'latest', edition: array{id: int, edition_type: string, edition_key: string, period_start: string, period_end: string, title: string, slug: string, published_at: string}}>
     */
    public function projectOrdered(iterable $rows, MagazineEditionType $type, DateTimeImmutable $asOf): iterable
    {
        $period = $this->current->currentPeriod($type, $asOf);
        if ($period === null) {
            return;
        }
        $start = $period->start->format('Y-m-d');
        foreach ($rows as $row) {
            $snapshot = (array) $row;
            $candidate = $this->reader->project($snapshot, $asOf);
            if ($candidate === null || $candidate['edition_type'] !== $type->value) {
                continue;
            }
            if ($candidate['period_start'] === $start) {
                $current = $this->current->projectCurrent($snapshot, $type, $asOf);
                if ($current !== null) {
                    yield ['source' => 'current', 'edition' => $current];
                }
            } elseif ($candidate['period_end'] < $start) {
                yield ['source' => 'latest', 'edition' => $candidate];
            }
        }
    }
}
