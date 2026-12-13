<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineArticleRole;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;
use stdClass;

/** Read-only content snapshot for a previously resolved edition. No public route or cache. */
final class MagazinePublicEditorialDataProvider
{
    public function __construct(private readonly MagazinePublicEditionReader $reader) {}

    /**
     * Read edition, assignments and news in one statement. Caller supplies the trusted server clock.
     * Return null if the edition is unavailable or has no renderable articles.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $editionId, DateTimeImmutable $asOf): ?array
    {
        if ($editionId < 1) {
            return null;
        }

        return $this->findMatching('e.id', $editionId, $asOf);
    }

    /** @return array<string, mixed>|null */
    public function findByKey(string $editionKey, DateTimeImmutable $asOf): ?array
    {
        return $this->findMatching('e.edition_key', $editionKey, $asOf);
    }

    /** @return array<string, mixed>|null */
    private function findMatching(string $column, int|string $value, DateTimeImmutable $asOf): ?array
    {
        if (config('app.timezone') !== 'Asia/Dhaka') {
            return null;
        }
        $clock = $asOf->setTimezone(new DateTimeZone('Asia/Dhaka'));
        $rows = DB::table('magazine_editions as e')
            ->useWritePdo()
            ->join('homepage_layouts as l', 'l.id', '=', 'e.homepage_layout_id')
            ->leftJoin('magazine_edition_articles as a', 'a.magazine_edition_id', '=', 'e.id')
            ->leftJoin('news_posts as n', 'n.id', '=', 'a.news_post_id')
            ->where('l.key', 'magazine-edition')
            ->where($column, $value)
            ->where('e.status', 'published')
            ->whereNull('e.archived_at')
            ->where('e.period_start', '<=', $clock->format('Y-m-d'))
            ->where('e.published_at', '<=', $clock->format('Y-m-d H:i:s'))
            ->orderBy('a.position')->orderBy('a.id')
            ->get(['e.id', 'e.edition_type', 'e.edition_key', 'e.year', 'e.month', 'e.week', 'e.period_start', 'e.period_end', 'e.title', 'e.slug', 'e.status', 'e.version', 'e.published_at', 'e.archived_at', 'e.description', 'e.cover_image', 'l.key as layout_key', 'a.magazine_edition_id as assignment_edition_id', 'a.news_post_id as news_post_id', 'a.position as position', 'a.role as role', 'n.id as found_news_id', 'n.status as news_status', 'n.is_active as news_active', 'n.published_at as news_published_at', 'n.scheduled_at as news_scheduled_at', 'n.news_title as news_title', 'n.slug as news_slug', 'n.news_thumbnail as news_thumbnail', 'n.meta_description as news_meta_description']);
        $first = $rows->first();
        if ($first === null) {
            return null;
        }
        $edition = (array) $first;
        if ($column === 'e.edition_key' && ($edition['edition_key'] ?? null) !== $value) {
            return null;
        }
        $result = $this->project($edition, $rows, $asOf);
        if ($result === null) {
            return null;
        }
        $cover = $this->coverPath($edition['cover_image'] ?? null);
        if ($cover !== null && $this->coverAvailable($cover)) {
            $result['cover_url'] = '/storage/'.$cover;
        }

        return $result;
    }

    /**
     * Internal SQL snapshots only. Escape all returned text; no news body, actor IDs or audit data.
     * Outside-period assignments remain valid; public visibility is evaluated now.
     *
     * @param  array<string, mixed>  $edition
     * @param  iterable<array<string, mixed>|stdClass>  $rows
     * @return array<string, mixed>|null
     */
    public function project(array $edition, iterable $rows, DateTimeImmutable $asOf): ?array
    {
        $metadata = $this->reader->project($edition, $asOf);
        if ($metadata === null || $metadata['period_start'] > $asOf->setTimezone(new DateTimeZone('Asia/Dhaka'))->format('Y-m-d')) {
            return null;
        }
        $articles = [];
        $ids = [];
        $positions = [];
        foreach ($rows as $row) {
            $article = $this->projectArticle((array) $row, $metadata['id'], $asOf);
            if ($article === null) {
                continue;
            }
            if (isset($ids[$article['id']]) || isset($positions[$article['position']])) {
                return null;
            }
            $ids[$article['id']] = true;
            $positions[$article['position']] = true;
            $articles[] = $article;
        }
        if ($articles === []) {
            return null;
        }
        usort($articles, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);
        $description = $edition['description'] ?? null;
        if (! is_string($description) || strlen($description) > 60000 || preg_match('//u', $description) !== 1 || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $description) === 1 || trim($description) === '') {
            $description = null;
        }

        return ['edition' => $metadata, 'description' => $description, 'cover_url' => null, 'articles' => $articles];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{id: int, title: string, slug: string, role: string, position: int, published_at: string, thumbnail_url: ?string, excerpt?: string}|null
     */
    public function projectArticle(array $row, int $editionId, DateTimeImmutable $asOf): ?array
    {
        $id = $this->positiveInteger($row['news_post_id'] ?? null);
        $position = $this->positiveInteger($row['position'] ?? null);
        $role = $row['role'] ?? null;
        if ($editionId < 1 || $this->positiveInteger($row['assignment_edition_id'] ?? null) !== $editionId || $id === null || $this->positiveInteger($row['found_news_id'] ?? null) !== $id || $position === null || $position > 4294967295 || ! is_string($role) || MagazineArticleRole::tryFrom($role) === null) {
            return null;
        }
        if (($row['news_status'] ?? null) !== 'published' || ! in_array($row['news_active'] ?? null, [true, 1, '1'], true) || ! array_key_exists('news_scheduled_at', $row)) {
            return null;
        }
        $published = $this->date($row['news_published_at'] ?? null);
        $scheduled = $this->date($row['news_scheduled_at']);
        if ($published === null || $published > $asOf || ($row['news_scheduled_at'] !== null && ($scheduled === null || $scheduled > $asOf))) {
            return null;
        }
        $title = $row['news_title'] ?? null;
        $slug = $row['news_slug'] ?? null;
        if (! is_string($title) || preg_match('/\A[^\x00-\x1f\x7f]{1,255}\z/u', $title) !== 1 || preg_match('/\S/u', $title) !== 1 || ! is_string($slug) || strlen($slug) > 1024 || preg_match('/\A[\p{L}\p{M}\p{N}]+(?:-[\p{L}\p{M}\p{N}]+)*\z/u', $slug) !== 1) {
            return null;
        }
        $thumbnail = $row['news_thumbnail'] ?? null;
        $thumbnailUrl = is_string($thumbnail) && strlen($thumbnail) <= 255 && preg_match('/\Anews-thumbnails\/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)\z/i', $thumbnail) === 1 && str_starts_with($thumbnail, 'news-thumbnails/') ? '/storage/'.$thumbnail : null;

        $article = ['id' => $id, 'title' => $title, 'slug' => $slug, 'role' => $role, 'position' => $position, 'published_at' => $published->format(DATE_ATOM), 'thumbnail_url' => $thumbnailUrl];
        if ($role === MagazineArticleRole::Featured->value) {
            $excerpt = self::featuredExcerpt($row['news_meta_description'] ?? null);
            if ($excerpt !== null) {
                $article['excerpt'] = $excerpt;
            }
        }

        return $article;
    }

    /** A bounded plain-text summary, never the full news body. */
    public static function featuredExcerpt(mixed $value): ?string
    {
        if (! is_string($value) || strlen($value) > 4096 || preg_match('//u', $value) !== 1 || preg_match('/[<>\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', $value) === 1) {
            return null;
        }
        $words = preg_split('/\s+/u', trim($value), -1, PREG_SPLIT_NO_EMPTY);
        if ($words === false || $words === []) {
            return null;
        }
        $text = implode(' ', array_slice($words, 0, 30));
        preg_match_all('/\X/u', $text, $characters);
        $shortened = count($words) > 30 || count($characters[0]) > 240;
        $text = implode('', array_slice($characters[0], 0, 240));

        return $text.($shortened ? '…' : '');
    }

    public function coverPath(mixed $path): ?string
    {
        return is_string($path) && strlen($path) <= 255 && str_starts_with($path, 'magazine-covers/') && preg_match('/\Amagazine-covers\/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)\z/i', $path) === 1 ? $path : null;
    }

    public function validCoverBytes(string $path, string $bytes): bool
    {
        if ($this->coverPath($path) === null || strlen($bytes) > 5 * 1024 * 1024) {
            return false;
        }
        $expected = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => IMAGETYPE_JPEG,
            'png' => IMAGETYPE_PNG,
            'webp' => IMAGETYPE_WEBP,
            default => 0,
        };
        $info = @getimagesizefromstring($bytes);

        return $info !== false && $info[2] === $expected && $info[0] > 0 && $info[1] > 0 && $info[0] <= 4096 && $info[1] <= 4096 && $info[0] * $info[1] <= 16000000;
    }

    private function coverAvailable(string $path): bool
    {
        try {
            $disk = Storage::disk('public');
            if (! $disk->exists($path) || $disk->size($path) > 5 * 1024 * 1024) {
                return false;
            }
            $bytes = $disk->get($path);

            return is_string($bytes) && $this->validCoverBytes($path, $bytes);
        } catch (FilesystemException) {
            return false;
        }
    }

    private function date(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\z/', $value) !== 1 || substr($value, 0, 4) === '0000') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('Asia/Dhaka'));

        return $date !== false && $date->format('Y-m-d H:i:s') === $value ? $date : null;
    }

    private function positiveInteger(mixed $value): ?int
    {
        if (is_string($value) && preg_match('/\A[1-9][0-9]*\z/', $value) === 1) {
            $value = filter_var($value, FILTER_VALIDATE_INT);
        }

        return is_int($value) && $value > 0 ? $value : null;
    }
}
