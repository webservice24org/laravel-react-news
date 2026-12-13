<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionType;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Public edition links are independent of the site's selected default edition. */
final class MagazineEditionNavigation
{
    private const RECENT_PER_TYPE = 60;

    public function __construct(
        private readonly MagazinePublicEditionResolver $editions,
        private readonly MagazinePublicEditorialDataProvider $editorial,
        private readonly MagazineHomepageDataResolver $homepage,
    ) {}

    public static function period(string $key): ?MagazineEditionPeriod
    {
        try {
            if (preg_match('/\Aweekly-([0-9]{4})-w([0-9]{2})\z/', $key, $matches) === 1) {
                return MagazineEditionPeriod::weekly((int) $matches[1], (int) $matches[2]);
            }
            if (preg_match('/\Amonthly-([0-9]{4})-([0-9]{2})\z/', $key, $matches) === 1) {
                return MagazineEditionPeriod::monthly((int) $matches[1], (int) $matches[2]);
            }
        } catch (InvalidArgumentException) {
            return null;
        }

        return null;
    }

    /** @return array<string, mixed>|null */
    public function find(string $key, DateTimeImmutable $asOf): ?array
    {
        $period = self::period($key);
        if ($period === null || $period->start > $asOf) {
            return null;
        }

        return $this->homepage->stable(function () use ($key, $asOf): ?array {
            $data = $this->editorial->findByKey($key, $asOf);
            if ($data === null || ($data['edition']['edition_key'] ?? null) !== $key || empty($data['articles'])) {
                return null;
            }

            return $data;
        });
    }

    /**
     * Recent metadata candidates, plus one batched article eligibility read. No cover decoding or per-edition query.
     * A link is advisory; every destination revalidates the complete edition independently.
     *
     * @return list<array{key: string, year: int, type: string, number: int, start: string, end: string}>
     */
    public function catalog(DateTimeImmutable $asOf): array
    {
        if (config('app.timezone') !== 'Asia/Dhaka') {
            return [];
        }
        $candidates = [];
        foreach (MagazineEditionType::cases() as $type) {
            $count = 0;
            foreach ($this->editions->candidates($type, $asOf) as $candidate) {
                $edition = $candidate['edition'];
                $candidates[$edition['id']] = $edition;
                if (++$count >= self::RECENT_PER_TYPE) {
                    break;
                }
            }
        }
        if ($candidates === []) {
            return [];
        }
        $cutoff = $asOf->setTimezone(new DateTimeZone('Asia/Dhaka'))->format('Y-m-d H:i:s');
        $rows = DB::table('magazine_edition_articles as a')->useWritePdo()
            ->join('news_posts as n', 'n.id', '=', 'a.news_post_id')
            ->whereIn('a.magazine_edition_id', array_keys($candidates))
            ->where('n.status', 'published')->where('n.is_active', true)
            ->where('n.published_at', '<=', $cutoff)
            ->where(static function ($query) use ($cutoff): void {
                $query->whereNull('n.scheduled_at')->orWhere('n.scheduled_at', '<=', $cutoff);
            })
            ->get(['a.magazine_edition_id as assignment_edition_id', 'a.news_post_id as news_post_id', 'a.position as position', 'a.role as role', 'n.id as found_news_id', 'n.status as news_status', 'n.is_active as news_active', 'n.published_at as news_published_at', 'n.scheduled_at as news_scheduled_at', 'n.news_title as news_title', 'n.slug as news_slug', 'n.news_thumbnail as news_thumbnail']);
        $eligible = [];
        $invalid = [];
        $ids = [];
        $positions = [];
        foreach ($rows as $row) {
            $id = (int) $row->assignment_edition_id;
            $article = $this->editorial->projectArticle((array) $row, $id, $asOf);
            if ($article === null) {
                continue;
            }
            if (isset($ids[$id][$article['id']]) || isset($positions[$id][$article['position']])) {
                $invalid[$id] = true;
            }
            $ids[$id][$article['id']] = true;
            $positions[$id][$article['position']] = true;
            $eligible[$id] = true;
        }
        $links = [];
        foreach ($candidates as $id => $edition) {
            if (isset($eligible[$id]) && ! isset($invalid[$id])) {
                $link = self::link($edition['edition_key']);
                if ($link !== null) {
                    $links[] = $link;
                }
            }
        }
        usort($links, static fn (array $a, array $b): int => strcmp($b['start'], $a['start']) ?: strcmp($a['key'], $b['key']));

        return $links;
    }

    /** @return array{key: string, year: int, type: string, number: int, start: string, end: string}|null */
    public static function link(string $key): ?array
    {
        $period = self::period($key);
        if ($period === null) {
            return null;
        }

        return ['key' => $period->key, 'year' => $period->year, 'type' => $period->type->value, 'number' => $period->week ?? $period->month, 'start' => $period->start->format('Y-m-d'), 'end' => $period->endDate()];
    }
}
