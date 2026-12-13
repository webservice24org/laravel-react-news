<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineArticleAssignment;
use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineAssignmentMode;
use App\Domain\Magazine\MagazineAssignmentRules;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionType;
use App\Models\MagazineEdition;
use App\Models\MagazineEditionArticle;
use App\Models\MagazineEditionEvent;
use App\Models\NewsPost;
use App\Models\User;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/** Internal writer; do not expose before assignment audit and HTTP authorization integration. */
final class MagazineAutomaticAssignment
{
    /**
     * @param  array<array-key, mixed>  $confirmedArticleIds
     * @param  array<array-key, mixed>  $confirmedExisting  Ordered assignment value objects from the preview.
     */
    public function commit(int $editionId, int $expectedVersion, int $actorId, array $confirmedArticleIds, array $confirmedExisting, DateTimeInterface $asOf, int $limit = 20, ?int $categoryId = null): MagazineEdition
    {
        if ($editionId < 1 || $expectedVersion < 1 || $expectedVersion > 4294967295 || $actorId < 1 || $limit < 1 || $limit > 100 || count($confirmedArticleIds) > $limit || array_is_list($confirmedArticleIds) === false || array_is_list($confirmedExisting) === false || ($categoryId !== null && $categoryId < 1)) {
            throw new InvalidArgumentException('Invalid automatic assignment request.');
        }
        foreach ($confirmedArticleIds as $id) {
            if (is_int($id) === false || $id < 1) {
                throw new InvalidArgumentException('Invalid article identity.');
            }
        }
        if (count(array_unique($confirmedArticleIds)) !== count($confirmedArticleIds)) {
            throw new InvalidArgumentException('Duplicate article identity.');
        }
        foreach ($confirmedExisting as $assignment) {
            if (($assignment instanceof MagazineArticleAssignment) === false) {
                throw new InvalidArgumentException('Invalid existing assignment confirmation.');
            }
        }
        $reference = DateTimeImmutable::createFromInterface($asOf)->setTimezone(new DateTimeZone('Asia/Dhaka'));
        if ($reference > now() || config('app.timezone') !== 'Asia/Dhaka') {
            throw new InvalidArgumentException('Invalid reference time or timezone.');
        }

        return DB::transaction(function () use ($editionId, $expectedVersion, $actorId, $confirmedArticleIds, $confirmedExisting, $reference, $limit, $categoryId): MagazineEdition {
            $owner = DB::table('homepage_layouts')->where('key', 'magazine-edition')->lockForUpdate()->first();
            if ($owner === null) {
                throw new RuntimeException('Magazine layout is unavailable.');
            }
            $edition = MagazineEdition::query()->where('homepage_layout_id', (int) $owner->id)->whereKey($editionId)->lockForUpdate()->firstOrFail();
            if ($edition->getAttribute('version') !== $expectedVersion) {
                throw new DomainException('Stale edition version.');
            }
            $actor = User::query()->whereKey($actorId)->lockForUpdate()->first();
            if ($actor === null || $actor->getAttribute('is_active') !== true || $actor->roles()->where('name', 'Admin')->where('guard_name', 'web')->lockForUpdate()->first() === null) {
                throw new InvalidArgumentException('Invalid administrator.');
            }
            $rules = new MagazineAssignmentRules;
            $rules->assertEditable($edition->getAttribute('status'));
            $rows = MagazineEditionArticle::query()->where('magazine_edition_id', $editionId)->orderBy('position')->lockForUpdate()->get();
            $existing = [];
            $byId = [];
            $last = 0;
            foreach ($rows as $row) {
                $id = (int) $row->getAttribute('news_post_id');
                $byId[$id] = $row;
                $existing[] = new MagazineArticleAssignment($id, $row->getAttribute('role'), (int) $row->getAttribute('position'));
                $last = max($last, (int) $row->getAttribute('position'));
            }
            $rules->assertUnique($existing);
            if ($existing != $confirmedExisting) {
                throw new DomainException('Existing assignments changed. Refresh and retry.');
            }
            $before = $edition->getRawOriginal() + ['assignments' => $rows->map(fn (MagazineEditionArticle $row): array => $row->getRawOriginal())->all()];
            $period = $edition->getAttribute('edition_type') === MagazineEditionType::Weekly
                ? MagazineEditionPeriod::weekly((int) $edition->getAttribute('year'), (int) $edition->getAttribute('week'))
                : MagazineEditionPeriod::monthly((int) $edition->getAttribute('year'), (int) $edition->getAttribute('month'));
            $cutoff = $reference->format('Y-m-d H:i:s');
            // Current locking read: never trust the earlier nonlocking preview.
            $query = NewsPost::query()->where('news_posts.status', 'published')
                ->where('news_posts.is_active', true)
                ->whereNotNull('news_posts.published_at')
                ->where('news_posts.published_at', '<=', $cutoff)
                ->where('news_posts.published_at', '>=', $period->start->format('Y-m-d H:i:s'))
                ->where('news_posts.published_at', '<', $period->endExclusive->format('Y-m-d H:i:s'))
                ->where(function (Builder $query) use ($cutoff): void {
                    $query->whereNull('news_posts.scheduled_at')->orWhere('news_posts.scheduled_at', '<=', $cutoff);
                })
                ->whereNotIn('news_posts.id', array_keys($byId));
            if ($categoryId !== null) {
                // The legacy pivot permits duplicate pairs. Lock and deduplicate
                // membership IDs before querying news to match the preview's EXISTS semantics.
                $category = DB::table('categories')->where('id', $categoryId)->lockForUpdate()->first();
                $members = $category === null ? [] : DB::table('category_news_post')
                    ->where('category_id', $categoryId)->orderBy('news_post_id')->lockForUpdate()->pluck('news_post_id')->all();
                $query->whereIntegerInRaw('news_posts.id', array_values(array_unique($members)));
            }
            $articles = $query->orderByDesc('news_posts.published_at')->orderByDesc('news_posts.id')
                ->limit($limit)->lockForUpdate()->get(['news_posts.*']);
            $selected = [];
            $additions = [];
            foreach ($articles as $article) {
                $id = (int) $article->getAttribute('id');
                $selected[] = $id;
                $rules->assertEligible($period, MagazineAssignmentMode::Automatic, (string) $article->getAttribute('status'), (bool) $article->getAttribute('is_active'), $article->getAttribute('published_at'), $article->getAttribute('scheduled_at'), $reference, false);
                $additions[] = new MagazineArticleAssignment($id, MagazineArticleRole::Standard, ++$last);
            }
            if ($selected !== $confirmedArticleIds) {
                throw new DomainException('Automatic selection changed. Refresh and retry.');
            }
            $rules->appendAutomatic($edition->getAttribute('status'), $existing, $additions);
            if ($additions === []) {
                return $edition;
            }
            if ($expectedVersion === 4294967295) {
                throw new InvalidArgumentException('Edition version overflow.');
            }
            foreach ($additions as $addition) {
                $row = new MagazineEditionArticle;
                $row->forceFill(['magazine_edition_id' => $editionId, 'news_post_id' => $addition->newsPostId, 'role' => $addition->role, 'position' => $addition->position, 'assigned_by' => $actorId]);
                if ($row->save() === false) {
                    throw new RuntimeException('Assignment was cancelled.');
                }
            }
            $edition->forceFill(['version' => $expectedVersion + 1, 'updated_by' => $actorId]);
            if ($edition->save() === false) {
                throw new RuntimeException('Edition update was cancelled.');
            }
            $edition->refresh();
            $after = $edition->getRawOriginal() + ['assignments' => MagazineEditionArticle::query()->where('magazine_edition_id', $editionId)->orderBy('position')->lockForUpdate()->get()->map(fn (MagazineEditionArticle $row): array => $row->getRawOriginal())->all()];
            $event = new MagazineEditionEvent;
            $event->forceFill(['magazine_edition_id' => $editionId, 'action' => 'assign_automatic_articles', 'actor_id' => $actorId, 'previous_version' => $expectedVersion, 'new_version' => $expectedVersion + 1, 'before_snapshot' => $before, 'after_snapshot' => $after, 'created_at' => now()]);
            if ($event->save() === false) {
                throw new RuntimeException('Assignment audit was cancelled.');
            }

            return $edition;
        }, 3);
    }
}
