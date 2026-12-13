<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineArticleAssignment;
use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineAssignmentMode;
use App\Domain\Magazine\MagazineAssignmentRules;
use App\Domain\Magazine\MagazineEditionLifecycleRules;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/** Advisory internal reader, never an authorization check or a publication writer. */
final class MagazinePublicationReadiness
{
    /**
     * A single SQL statement reads the edition and its assigned news. No candidate discovery,
     * lifecycle mutation or automatic repair. HTTP callers must authorize the actor separately.
     * A writer must re-evaluate locked fresh rows and the trusted clock before committing.
     *
     * @return array{editionId: int, version: int, asOf: string, ready: bool, articleCount: int, eligibleCount: int, blockers: list<array{code: string, newsPostId: ?int}>, warnings: list<array{code: string, newsPostId: ?int}>}
     */
    public function inspect(int $editionId, int $expectedVersion): array
    {
        if ($editionId < 1 || $expectedVersion < 1 || $expectedVersion > MagazineEditionLifecycleRules::MAX_VERSION) {
            throw new InvalidArgumentException('Invalid edition identity or version.');
        }
        if (config('app.timezone') !== 'Asia/Dhaka') {
            throw new InvalidArgumentException('Unexpected news timestamp timezone.');
        }
        $rows = DB::table('magazine_editions as e')
            ->join('homepage_layouts as l', 'l.id', '=', 'e.homepage_layout_id')
            ->leftJoin('magazine_edition_articles as a', 'a.magazine_edition_id', '=', 'e.id')
            ->leftJoin('news_posts as n', 'n.id', '=', 'a.news_post_id')
            ->where('l.key', 'magazine-edition')->where('e.id', $editionId)
            ->orderBy('a.position')->orderBy('a.id')
            ->get(['e.*', 'a.id as assignment_id', 'a.news_post_id as news_post_id', 'a.position as position', 'a.role as role', 'n.id as found_news_id', 'n.status as news_status', 'n.is_active as news_active', 'n.published_at as news_published_at', 'n.scheduled_at as news_scheduled_at']);
        $first = $rows->first();
        if ($first === null) {
            throw new InvalidArgumentException('Magazine edition not found.');
        }
        $edition = (array) $first;
        $assignments = [];
        foreach ($rows as $row) {
            if ($row->assignment_id !== null) {
                $assignments[] = (array) $row;
            }
        }
        $cover = $edition['cover_image'];
        $coverAvailable = is_string($cover) && $this->validCoverPath($cover) && Storage::disk('public')->exists($cover);

        return $this->evaluate($edition, $assignments, $expectedVersion, DateTimeImmutable::createFromInterface(now()), $coverAvailable);
    }

    /**
     * Pure projection from trusted server-side snapshots (SQL column aliases from inspect).
     * A manual outside-period override is not stored on the assignment row; preserve existing
     * curation and warn on out-of-period rows instead of inferring assignment provenance.
     * Positions need only be positive and unique: removals may legitimately leave gaps.
     *
     * @param  array<string, mixed>  $edition
     * @param  list<array<string, mixed>>  $assignments
     * @return array{editionId: int, version: int, asOf: string, ready: bool, articleCount: int, eligibleCount: int, blockers: list<array{code: string, newsPostId: ?int}>, warnings: list<array{code: string, newsPostId: ?int}>}
     */
    public function evaluate(array $edition, array $assignments, int $expectedVersion, DateTimeImmutable $asOf, bool $coverAvailable): array
    {
        $editionId = (int) ($edition['id'] ?? 0);
        $version = (int) ($edition['version'] ?? 0);
        if ($editionId < 1 || $expectedVersion < 1 || $expectedVersion > MagazineEditionLifecycleRules::MAX_VERSION) {
            throw new InvalidArgumentException('Invalid edition identity or version.');
        }
        $blockers = [];
        $warnings = [];
        $status = MagazineEditionStatus::tryFrom((string) ($edition['status'] ?? ''));
        if ($status === null) {
            $blockers[] = $this->issue('invalid_lifecycle_state');
        } else {
            try {
                (new MagazineEditionLifecycleRules)->assertState($status, $version, $this->date($edition['published_at'] ?? null), $this->date($edition['archived_at'] ?? null), $asOf);
            } catch (InvalidArgumentException) {
                $blockers[] = $this->issue('invalid_lifecycle_state');
            }
            if ($status !== MagazineEditionStatus::Draft) {
                $blockers[] = $this->issue('not_draft');
            }
        }
        if ($version !== $expectedVersion) {
            $blockers[] = $this->issue('stale_version');
        }
        if ($version >= MagazineEditionLifecycleRules::MAX_VERSION) {
            $blockers[] = $this->issue('version_limit');
        }
        $period = null;
        try {
            $period = match ($edition['edition_type'] ?? null) {
                'weekly' => MagazineEditionPeriod::weekly((int) ($edition['year'] ?? 0), (int) ($edition['week'] ?? 0)),
                'monthly' => MagazineEditionPeriod::monthly((int) ($edition['year'] ?? 0), (int) ($edition['month'] ?? 0)),
                default => throw new InvalidArgumentException('Invalid edition type.'),
            };
            if ($period->key !== ($edition['edition_key'] ?? null) || $period->month !== (int) ($edition['month'] ?? 0) || ($period->week === null ? ($edition['week'] ?? null) !== null : $period->week !== (int) ($edition['week'] ?? 0)) || $period->start->format('Y-m-d') !== ($edition['period_start'] ?? null) || $period->endDate() !== ($edition['period_end'] ?? null)) {
                throw new InvalidArgumentException('Invalid edition period.');
            }
        } catch (InvalidArgumentException) {
            $period = null;
            $blockers[] = $this->issue('invalid_period');
        }
        $title = $edition['title'] ?? null;
        if (! is_string($title) || preg_match('/\A[^\x00-\x1f\x7f]{1,255}\z/u', $title) !== 1 || preg_match('/\S/u', $title) !== 1) {
            $blockers[] = $this->issue('invalid_title');
        }
        $slug = $edition['slug'] ?? null;
        if (! is_string($slug) || strlen($slug) > 191 || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug) !== 1 || ($slug !== ($edition['edition_key'] ?? null) && preg_match('/\A(?:weekly-[0-9]{4}-w[0-9]{2}|monthly-[0-9]{4}-[0-9]{2})\z/', $slug) === 1)) {
            $blockers[] = $this->issue('invalid_slug');
        }
        $description = $edition['description'] ?? null;
        if ($description === null) {
            $warnings[] = $this->issue('description_missing');
        } elseif (! is_string($description) || strlen($description) > 60000 || preg_match('//u', $description) !== 1 || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $description) === 1) {
            $blockers[] = $this->issue('invalid_description');
        } elseif (trim($description) === '') {
            $warnings[] = $this->issue('description_missing');
        }
        $cover = $edition['cover_image'] ?? null;
        if ($cover === null) {
            $warnings[] = $this->issue('cover_missing');
        } elseif (! is_string($cover) || ! $this->validCoverPath($cover)) {
            $blockers[] = $this->issue('invalid_cover_reference');
        } elseif (! $coverAvailable) {
            $blockers[] = $this->issue('cover_unavailable');
        }
        if ($assignments === []) {
            $blockers[] = $this->issue('no_articles');
        }
        $rules = new MagazineAssignmentRules;
        $seen = [];
        $positions = [];
        $eligible = 0;
        foreach ($assignments as $row) {
            $id = (int) ($row['news_post_id'] ?? 0);
            $position = (int) ($row['position'] ?? 0);
            $role = MagazineArticleRole::tryFrom((string) ($row['role'] ?? ''));
            try {
                if ($role === null) {
                    throw new InvalidArgumentException('Invalid role.');
                }
                $assignment = new MagazineArticleAssignment($id, $role, $position);
                if (isset($seen[$assignment->newsPostId]) || isset($positions[$assignment->position])) {
                    $blockers[] = $this->issue('duplicate_article_or_position', $id);
                }
                $seen[$assignment->newsPostId] = true;
                $positions[$assignment->position] = true;
            } catch (InvalidArgumentException) {
                $blockers[] = $this->issue('invalid_assignment', $id > 0 ? $id : null);
            }
            if ($id < 1 || (int) ($row['found_news_id'] ?? 0) !== $id) {
                $blockers[] = $this->issue('article_missing', $id > 0 ? $id : null);

                continue;
            }
            if ($period === null) {
                continue;
            }
            try {
                $published = $this->date($row['news_published_at'] ?? null);
                $scheduled = $this->date($row['news_scheduled_at'] ?? null);
                $rules->assertEligible($period, MagazineAssignmentMode::Manual, (string) ($row['news_status'] ?? ''), in_array($row['news_active'] ?? null, [true, 1, '1'], true), $published, $scheduled, $asOf, true);
                $eligible++;
                if ($published !== null && ! $period->contains($published)) {
                    $warnings[] = $this->issue('outside_period', $id);
                }
            } catch (InvalidArgumentException) {
                $blockers[] = $this->issue('article_ineligible', $id);
            }
        }

        return ['editionId' => $editionId, 'version' => $version, 'asOf' => $asOf->format(DATE_ATOM), 'ready' => $blockers === [], 'articleCount' => count($assignments), 'eligibleCount' => $eligible, 'blockers' => $blockers, 'warnings' => $warnings];
    }

    private function validCoverPath(string $path): bool
    {
        return strlen($path) <= 255 && str_starts_with($path, 'magazine-covers/') && preg_match('/\Amagazine-covers\/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)\z/i', $path) === 1;
    }

    private function date(mixed $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }
        if (! is_string($value) || preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\z/', $value) !== 1) {
            throw new InvalidArgumentException('Invalid stored timestamp.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('Asia/Dhaka'));
        if ($date === false || $date->format('Y-m-d H:i:s') !== $value) {
            throw new InvalidArgumentException('Invalid stored timestamp.');
        }

        return $date;
    }

    /** @return array{code: string, newsPostId: ?int} */
    private function issue(string $code, ?int $newsPostId = null): array
    {
        return ['code' => $code, 'newsPostId' => $newsPostId];
    }
}
