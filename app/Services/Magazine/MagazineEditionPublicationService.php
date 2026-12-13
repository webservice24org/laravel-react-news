<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineEditionLifecycleRules;
use App\Domain\Magazine\MagazineEditionStatus;
use App\Models\MagazineEdition;
use App\Models\MagazineEditionEvent;
use App\Models\User;
use DateTimeImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

/** Internal writer. No HTTP endpoint; callers must bind actor identity to authenticated context. */
final class MagazineEditionPublicationService
{
    public function publish(int $editionId, int $expectedVersion, int $actorId): MagazineEdition
    {
        if ($editionId < 1 || $actorId < 1 || $expectedVersion < 1 || $expectedVersion > MagazineEditionLifecycleRules::MAX_VERSION) {
            throw new InvalidArgumentException('Invalid publication request.');
        }
        if (config('app.timezone') !== 'Asia/Dhaka') {
            throw new InvalidArgumentException('Unexpected news timestamp timezone.');
        }

        return DB::transaction(function () use ($editionId, $expectedVersion, $actorId): MagazineEdition {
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
            if ($edition->getAttribute('status') !== MagazineEditionStatus::Draft) {
                throw new DomainException('Unsupported edition lifecycle transition.');
            }
            $rows = DB::table('magazine_edition_articles')->where('magazine_edition_id', $editionId)->orderBy('position')->orderBy('id')->lockForUpdate()->get();
            $ids = $rows->pluck('news_post_id')->map(static fn ($id): int => (int) $id)->all();
            // A separate locking read of the news records is deliberate: do not rely on the advisory inspect() query.
            $news = DB::table('news_posts')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get(['id', 'status', 'is_active', 'published_at', 'scheduled_at'])->keyBy('id');
            $assignments = [];
            $snapshot = [];
            foreach ($rows as $row) {
                $article = $news->get($row->news_post_id);
                $snapshot[] = (array) $row;
                $assignments[] = (array) $row + [
                    'found_news_id' => $article->id ?? null,
                    'news_status' => $article->status ?? null,
                    'news_active' => $article->is_active ?? null,
                    'news_published_at' => $article->published_at ?? null,
                    'news_scheduled_at' => $article->scheduled_at ?? null,
                ];
            }
            $raw = $edition->getRawOriginal();
            $cover = $raw['cover_image'] ?? null;
            $coverAvailable = is_string($cover) && strlen($cover) <= 255 && str_starts_with($cover, 'magazine-covers/') && preg_match('/\Amagazine-covers\/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)\z/i', $cover) === 1 && Storage::disk('public')->exists($cover);
            $asOf = DateTimeImmutable::createFromInterface(now());
            $readiness = (new MagazinePublicationReadiness)->evaluate($raw, $assignments, $expectedVersion, $asOf, $coverAvailable);
            if (! $readiness['ready']) {
                throw new DomainException('Publication readiness failed: '.implode(', ', array_unique(array_column($readiness['blockers'], 'code'))));
            }
            // Readiness has verified that both lifecycle timestamps are null for this draft.
            $plan = (new MagazineEditionLifecycleRules)->plan(MagazineEditionStatus::Draft, MagazineEditionStatus::Published, $expectedVersion, $expectedVersion, null, null, $asOf);
            $before = $raw + ['assignments' => $snapshot];
            $edition->forceFill($plan + ['updated_by' => $actorId]);
            if ($edition->save() === false) {
                throw new RuntimeException('Edition publication was cancelled.');
            }
            $edition->refresh();
            $event = new MagazineEditionEvent;
            $event->forceFill([
                'magazine_edition_id' => $editionId,
                'action' => 'publish',
                'actor_id' => $actorId,
                'previous_version' => $expectedVersion,
                'new_version' => $expectedVersion + 1,
                'before_snapshot' => $before,
                'after_snapshot' => $edition->getRawOriginal() + ['assignments' => $snapshot],
                'created_at' => $asOf,
            ]);
            if ($event->save() === false) {
                throw new RuntimeException('Edition publication audit was cancelled.');
            }

            return $edition;
        }, 3);
    }
}
