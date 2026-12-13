<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineEditionLifecycleRules;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Internal public-edition candidate reader; not a homepage resolver or article visibility check. */
final class MagazinePublicEditionReader
{
    /**
     * The caller supplies a trusted server clock. No request parameters may control this clock.
     * The returned metadata is plain text, not trusted HTML. Revalidate content before rendering.
     *
     * @return array{id: int, edition_type: string, edition_key: string, period_start: string, period_end: string, title: string, slug: string, published_at: string}|null
     */
    public function findPublished(int $id, DateTimeImmutable $asOf): ?array
    {
        if ($id < 1) {
            return null;
        }
        $row = DB::table('magazine_editions as e')
            ->useWritePdo()
            ->join('homepage_layouts as l', 'l.id', '=', 'e.homepage_layout_id')
            ->where('l.key', 'magazine-edition')
            ->where('e.id', $id)
            ->where('e.status', MagazineEditionStatus::Published->value)
            ->whereNull('e.archived_at')
            ->where('e.published_at', '<=', $asOf->setTimezone(new DateTimeZone('Asia/Dhaka'))->format('Y-m-d H:i:s'))
            ->first(['e.id', 'e.edition_type', 'e.edition_key', 'e.year', 'e.month', 'e.week', 'e.period_start', 'e.period_end', 'e.title', 'e.slug', 'e.status', 'e.version', 'e.published_at', 'e.archived_at', 'l.key as layout_key']);

        return $row === null ? null : $this->project((array) $row, $asOf);
    }

    /**
     * Validate a trusted SQL snapshot, not caller-supplied request data.
     * Period selection, article eligibility and cover availability are separate later concerns.
     *
     * @param  array<string, mixed>  $row
     * @return array{id: int, edition_type: string, edition_key: string, period_start: string, period_end: string, title: string, slug: string, published_at: string}|null
     */
    public function project(array $row, DateTimeImmutable $asOf): ?array
    {
        if (($row['layout_key'] ?? null) !== 'magazine-edition' || ($row['status'] ?? null) !== 'published' || ! array_key_exists('archived_at', $row) || $row['archived_at'] !== null) {
            return null;
        }
        $id = $this->positiveInteger($row['id'] ?? null);
        $version = $this->positiveInteger($row['version'] ?? null);
        $year = $this->positiveInteger($row['year'] ?? null);
        $month = $this->positiveInteger($row['month'] ?? null);
        $week = $this->positiveInteger($row['week'] ?? null);
        $published = $row['published_at'] ?? null;
        if ($id === null || $version === null || $year === null || $month === null || ! is_string($published) || preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\z/', $published) !== 1 || ! array_key_exists('week', $row)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $published, new DateTimeZone('Asia/Dhaka'));
        if ($date === false || $date->format('Y-m-d H:i:s') !== $published || substr($published, 0, 4) === '0000') {
            return null;
        }
        try {
            (new MagazineEditionLifecycleRules)->assertState(MagazineEditionStatus::Published, $version, $date, null, $asOf);
            $period = match ($row['edition_type'] ?? null) {
                'weekly' => $week === null ? null : MagazineEditionPeriod::weekly($year, $week),
                'monthly' => $row['week'] === null ? MagazineEditionPeriod::monthly($year, $month) : null,
                default => null,
            };
        } catch (InvalidArgumentException) {
            return null;
        }
        if ($period === null || $period->month !== $month || $period->key !== ($row['edition_key'] ?? null) || $period->start->format('Y-m-d') !== ($row['period_start'] ?? null) || $period->endDate() !== ($row['period_end'] ?? null)) {
            return null;
        }
        $title = $row['title'] ?? null;
        $slug = $row['slug'] ?? null;
        if (! is_string($title) || preg_match('/\A[^\x00-\x1f\x7f]{1,255}\z/u', $title) !== 1 || preg_match('/\S/u', $title) !== 1) {
            return null;
        }
        if (! is_string($slug) || strlen($slug) > 191 || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug) !== 1 || ($slug !== $period->key && preg_match('/\A(?:weekly-[0-9]{4}-w[0-9]{2}|monthly-[0-9]{4}-[0-9]{2})\z/', $slug) === 1)) {
            return null;
        }

        return [
            'id' => $id,
            'edition_type' => $period->type->value,
            'edition_key' => $period->key,
            'period_start' => $period->start->format('Y-m-d'),
            'period_end' => $period->endDate(),
            'title' => $title,
            'slug' => $slug,
            'published_at' => $date->format(DATE_ATOM),
        ];
    }

    private function positiveInteger(mixed $value): ?int
    {
        if (is_string($value) && preg_match('/\A[1-9][0-9]*\z/', $value) === 1) {
            $integer = filter_var($value, FILTER_VALIDATE_INT);
            $value = $integer === false ? null : $integer;
        }

        return is_int($value) && $value > 0 ? $value : null;
    }
}
