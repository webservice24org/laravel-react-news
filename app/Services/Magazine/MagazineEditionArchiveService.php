<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineEditionLifecycleRules;
use App\Domain\Magazine\MagazineEditionStatus;
use App\Models\MagazineEdition;
use App\Models\MagazineEditionEvent;
use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

/** Internal writer. No HTTP endpoint; callers must bind actor identity to authenticated context. */
final class MagazineEditionArchiveService
{
    public function archive(int $editionId, int $expectedVersion, int $actorId): MagazineEdition
    {
        return $this->transition($editionId, $expectedVersion, $actorId, MagazineEditionStatus::Archived);
    }

    public function restore(int $editionId, int $expectedVersion, int $actorId): MagazineEdition
    {
        return $this->transition($editionId, $expectedVersion, $actorId, MagazineEditionStatus::Published);
    }

    private function transition(int $editionId, int $expectedVersion, int $actorId, MagazineEditionStatus $target): MagazineEdition
    {
        if ($editionId < 1 || $actorId < 1 || $expectedVersion < 1 || $expectedVersion > MagazineEditionLifecycleRules::MAX_VERSION) {
            throw new InvalidArgumentException('Invalid lifecycle request.');
        }
        if (config('app.timezone') !== 'Asia/Dhaka') {
            throw new InvalidArgumentException('Unexpected news timestamp timezone.');
        }

        return DB::transaction(function () use ($editionId, $expectedVersion, $actorId, $target): MagazineEdition {
            // Same owner -> edition -> actor -> assignments -> news lock order as editorial writers.
            $owner = DB::table('homepage_layouts')->where('key', 'magazine-edition')->lockForUpdate()->first();
            if ($owner === null) {
                throw new RuntimeException('Magazine layout is unavailable.');
            }
            $edition = MagazineEdition::query()->where('homepage_layout_id', (int) $owner->id)->whereKey($editionId)->lockForUpdate()->firstOrFail();
            if ($edition->getAttribute('version') !== $expectedVersion) {
                throw new DomainException('Stale edition version.');
            }
            $actor = User::query()->whereKey($actorId)->lockForUpdate()->first();
            // A locking role read avoids stale permission snapshots in an outer transaction.
            if ($actor === null || $actor->getAttribute('is_active') !== true || $actor->roles()->where('name', 'Admin')->where('guard_name', 'web')->lockForUpdate()->first() === null) {
                throw new InvalidArgumentException('Invalid administrator.');
            }
            $status = $edition->getAttribute('status');
            $required = $target === MagazineEditionStatus::Archived ? MagazineEditionStatus::Published : MagazineEditionStatus::Archived;
            if ($status !== $required) {
                throw new DomainException('Unsupported edition lifecycle transition.');
            }
            $raw = $edition->getRawOriginal();
            $rows = DB::table('magazine_edition_articles')->where('magazine_edition_id', $editionId)->orderBy('position')->orderBy('id')->lockForUpdate()->get();
            $snapshot = [];
            foreach ($rows as $row) {
                $snapshot[] = (array) $row;
            }
            // Archival must remain possible even when a referenced article or cover becomes unavailable.
            // Restoration is a return to published visibility and must revalidate current content.
            if ($target === MagazineEditionStatus::Published) {
                $ids = $rows->pluck('news_post_id')->map(static fn ($id): int => (int) $id)->all();
                $news = DB::table('news_posts')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get(['id', 'status', 'is_active', 'published_at', 'scheduled_at'])->keyBy('id');
                $assignments = [];
                foreach ($rows as $row) {
                    $article = $news->get($row->news_post_id);
                    $assignments[] = (array) $row + [
                        'found_news_id' => $article->id ?? null,
                        'news_status' => $article->status ?? null,
                        'news_active' => $article->is_active ?? null,
                        'news_published_at' => $article->published_at ?? null,
                        'news_scheduled_at' => $article->scheduled_at ?? null,
                    ];
                }
                $cover = $raw['cover_image'] ?? null;
                $coverAvailable = is_string($cover) && strlen($cover) <= 255 && preg_match('/\Amagazine-covers\/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)\z/i', $cover) === 1 && Storage::disk('public')->exists($cover);
                // Reuse the content rules by projecting a draft in memory only. Real archived state
                // is validated separately below and never replaced in storage by this projection.
                $projection = array_replace($raw, ['status' => 'draft', 'published_at' => null, 'archived_at' => null]);
                $readiness = (new MagazinePublicationReadiness)->evaluate($projection, $assignments, $expectedVersion, DateTimeImmutable::createFromInterface(now()), $coverAvailable);
                if (! $readiness['ready']) {
                    throw new DomainException('Restoration readiness failed: '.implode(', ', array_unique(array_column($readiness['blockers'], 'code'))));
                }
            }
            $asOf = DateTimeImmutable::createFromInterface(now());
            $plan = (new MagazineEditionLifecycleRules)->plan($status, $target, $expectedVersion, $expectedVersion, $this->timestamp($raw['published_at'] ?? null), $this->timestamp($raw['archived_at'] ?? null), $asOf);
            // Do not rewrite the original publication timestamp, even via a model date cast.
            unset($plan['published_at']);
            $before = $raw + ['assignments' => $snapshot];
            $edition->forceFill($plan + ['updated_by' => $actorId]);
            if ($edition->save() === false) {
                throw new RuntimeException('Edition lifecycle update was cancelled.');
            }
            $edition->refresh();
            $event = new MagazineEditionEvent;
            $event->forceFill([
                'magazine_edition_id' => $editionId,
                'action' => $target === MagazineEditionStatus::Archived ? 'archive' : 'restore',
                'actor_id' => $actorId,
                'previous_version' => $expectedVersion,
                'new_version' => $expectedVersion + 1,
                'before_snapshot' => $before,
                'after_snapshot' => $edition->getRawOriginal() + ['assignments' => $snapshot],
                'created_at' => $asOf,
            ]);
            if ($event->save() === false) {
                throw new RuntimeException('Edition lifecycle audit was cancelled.');
            }

            return $edition;
        }, 3);
    }

    private function timestamp(mixed $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }
        if (! is_string($value)) {
            throw new InvalidArgumentException('Invalid lifecycle timestamp.');
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('Asia/Dhaka'));
        if ($parsed === false || $parsed->format('Y-m-d H:i:s') !== $value) {
            throw new InvalidArgumentException('Invalid lifecycle timestamp.');
        }

        return $parsed;
    }
}
