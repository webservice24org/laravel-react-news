<?php

namespace App\Domain\Magazine;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

final readonly class MagazineEditionPeriod
{
    private function __construct(
        public MagazineEditionType $type,
        public int $year,
        public int $month,
        public ?int $week,
        public string $key,
        public DateTimeImmutable $start,
        public DateTimeImmutable $endExclusive,
    ) {}

    public static function monthly(int $year, int $month): self
    {
        self::validateYear($year);
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException('Invalid edition month.');
        }

        $start = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month), self::timezone());

        return new self(MagazineEditionType::Monthly, $year, $month, null, sprintf('monthly-%04d-%02d', $year, $month), $start, $start->modify('+1 month'));
    }

    public static function weekly(int $isoYear, int $week): self
    {
        self::validateYear($isoYear);
        $anchor = new DateTimeImmutable(sprintf('%04d-12-28', $isoYear), self::timezone());
        if ($week < 1 || $week > (int) $anchor->format('W')) {
            throw new InvalidArgumentException('Invalid ISO edition week.');
        }

        $start = $anchor->setISODate($isoYear, $week, 1)->setTime(0, 0);

        return new self(MagazineEditionType::Weekly, $isoYear, (int) $start->format('n'), $week, sprintf('weekly-%04d-w%02d', $isoYear, $week), $start, $start->modify('+7 days'));
    }

    public function contains(DateTimeInterface $instant): bool
    {
        return $instant >= $this->start && $instant < $this->endExclusive;
    }

    public function endDate(): string
    {
        return $this->endExclusive->modify('-1 day')->format('Y-m-d');
    }

    private static function validateYear(int $year): void
    {
        if ($year < 1900 || $year > 9998) {
            throw new InvalidArgumentException('Edition year outside supported range.');
        }
    }

    private static function timezone(): DateTimeZone
    {
        return new DateTimeZone('Asia/Dhaka');
    }
}
