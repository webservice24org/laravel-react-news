<?php

namespace App\Domain\Magazine;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final class MagazineEditionCalendar
{
    /** @return list<MagazineEditionPeriod> */
    public function currentDraftCandidates(DateTimeInterface $now): array
    {
        $local = DateTimeImmutable::createFromInterface($now)->setTimezone(new DateTimeZone('Asia/Dhaka'));

        return [
            MagazineEditionPeriod::weekly((int) $local->format('o'), (int) $local->format('W')),
            MagazineEditionPeriod::monthly((int) $local->format('Y'), (int) $local->format('n')),
        ];
    }
}
