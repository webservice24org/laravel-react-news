<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineEditionType;
use DateTimeImmutable;

/** Compose fresh editorial content with the metadata-level edition priority. */
final class MagazineHomepageDataResolver
{
    public function __construct(
        private readonly MagazinePublicEditionResolver $editions,
        private readonly MagazinePublicEditorialDataProvider $editorial,
    ) {}

    /** @return array<string, mixed>|null */
    public function resolve(MagazineEditionType $type, DateTimeImmutable $asOf): ?array
    {
        return $this->stable(fn (): ?array => $this->select(
            $this->editions->candidates($type, $asOf),
            fn (int $id): ?array => $this->editorial->find($id, $asOf),
        ));
    }

    /**
     * Compare two complete uncached reads. Retry once on drift; fail closed if
     * the result is still changing. This is not a database lock or a guarantee
     * against a commit after the last read.
     *
     * @param  callable(): (array<string, mixed>|null)  $read
     * @return array<string, mixed>|null
     */
    public function stable(callable $read): ?array
    {
        $previous = $read();
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $fresh = $read();
            if ($fresh === $previous) {
                return $fresh;
            }
            $previous = $fresh;
        }

        return null;
    }

    /**
     * Internal validated metadata candidates in descending period order.
     * Re-read editorial data; discard changed metadata rather than pairing different snapshots.
     *
     * @param  iterable<array{source: 'current'|'latest', edition: array{id: int, edition_type: string, edition_key: string, period_start: string, period_end: string, title: string, slug: string, published_at: string}}>  $candidates
     * @param  callable(int): (array<string, mixed>|null)  $read
     * @return array<string, mixed>|null
     */
    public function select(iterable $candidates, callable $read): ?array
    {
        foreach ($candidates as $candidate) {
            $data = $read($candidate['edition']['id']);
            if ($data === null || ($data['edition'] ?? null) !== $candidate['edition'] || empty($data['articles'])) {
                continue;
            }

            return ['source' => $candidate['source'], 'data' => $data];
        }

        return null;
    }
}
