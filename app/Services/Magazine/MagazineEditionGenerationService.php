<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineEditionCalendar;
use App\Models\MagazineEdition;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class MagazineEditionGenerationService
{
    public function __construct(
        private readonly MagazineEditionCalendar $calendar,
        private readonly MagazineEditionRepository $repository,
        private readonly MagazineEditionDraftService $drafts,
    ) {}

    public function reference(?string $date = null): DateTimeImmutable
    {
        $timezone = new DateTimeZone('Asia/Dhaka');
        if ($date === null) {
            return DateTimeImmutable::createFromInterface(now())->setTimezone($timezone);
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Reference date must be a valid YYYY-MM-DD date.');
        }

        return $parsed;
    }

    /** @return list<array{key: string, start: string, end: string, exists: bool}> */
    public function preview(DateTimeInterface $reference): array
    {
        $rows = [];
        foreach ($this->calendar->currentDraftCandidates($reference) as $period) {
            $rows[] = [
                'key' => $period->key,
                'start' => $period->start->format('Y-m-d'),
                'end' => $period->endDate(),
                'exists' => $this->repository->findPeriod($period) !== null,
            ];
        }

        return $rows;
    }

    /** @return list<MagazineEdition> */
    public function generate(DateTimeInterface $reference): array
    {
        $periods = $this->calendar->currentDraftCandidates($reference);

        return DB::transaction(function () use ($periods): array {
            $editions = [];
            foreach ($periods as $period) {
                $editions[] = $this->drafts->ensureDraft($period);
            }

            return $editions;
        }, 3);
    }
}
