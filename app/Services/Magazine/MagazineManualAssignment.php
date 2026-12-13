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
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/** Internal writer; do not expose before assignment audit and HTTP authorization integration. */
final class MagazineManualAssignment
{
    /** @param  array<array-key, int>  $articleIds */
    public function assign(int $editionId, int $expectedVersion, int $actorId, array $articleIds, MagazineArticleRole $role = MagazineArticleRole::Standard, bool $allowOutsidePeriod = false): MagazineEdition
    {
        return $this->mutate($editionId, $expectedVersion, $actorId, $articleIds, false, $role, $allowOutsidePeriod);
    }

    /** @param  array<array-key, int>  $articleIds */
    public function remove(int $editionId, int $expectedVersion, int $actorId, array $articleIds): MagazineEdition
    {
        return $this->mutate($editionId, $expectedVersion, $actorId, $articleIds, true, MagazineArticleRole::Standard, false);
    }

    /** @param  array<array-key, int>  $articleIds */
    private function mutate(int $editionId, int $expectedVersion, int $actorId, array $articleIds, bool $remove, MagazineArticleRole $role, bool $allowOutsidePeriod): MagazineEdition
    {
        if ($editionId < 1 || $expectedVersion < 1 || $expectedVersion >= 4294967295 || $actorId < 1 || count($articleIds) < 1 || count($articleIds) > 100 || array_is_list($articleIds) === false) {
            throw new InvalidArgumentException('Invalid assignment request.');
        }
        foreach ($articleIds as $id) {
            if ($id < 1) {
                throw new InvalidArgumentException('Invalid article identity.');
            }
        }
        if (count(array_unique($articleIds)) !== count($articleIds)) {
            throw new InvalidArgumentException('Duplicate article identity.');
        }

        return DB::transaction(function () use ($editionId, $expectedVersion, $actorId, $articleIds, $remove, $role, $allowOutsidePeriod): MagazineEdition {
            $owner = DB::table('homepage_layouts')->where('key', 'magazine-edition')->lockForUpdate()->first();
            if ($owner === null) {
                throw new RuntimeException('Magazine layout is unavailable.');
            }
            $edition = MagazineEdition::query()->where('homepage_layout_id', (int) $owner->id)->whereKey($editionId)->lockForUpdate()->firstOrFail();
            if ($edition->getAttribute('version') !== $expectedVersion) {
                throw new DomainException('Stale edition version.');
            }
            $actor = User::query()->whereKey($actorId)->lockForUpdate()->first();
            if ($actor === null || $actor->getAttribute('is_active') !== true || $actor->hasRole('Admin') === false) {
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
            $before = $edition->getRawOriginal() + ['assignments' => $rows->map(fn (MagazineEditionArticle $row): array => $row->getRawOriginal())->all()];
            if ($remove) {
                foreach ($articleIds as $id) {
                    if (isset($byId[$id]) === false) {
                        throw new InvalidArgumentException('Article is not assigned to this edition.');
                    }
                }
                foreach ($articleIds as $id) {
                    if ($byId[$id]->delete() !== true) {
                        throw new RuntimeException('Assignment removal was cancelled.');
                    }
                }
            } else {
                if (config('app.timezone') !== 'Asia/Dhaka') {
                    throw new InvalidArgumentException('Unexpected news timestamp timezone.');
                }
                $period = $edition->getAttribute('edition_type') === MagazineEditionType::Weekly
                    ? MagazineEditionPeriod::weekly((int) $edition->getAttribute('year'), (int) $edition->getAttribute('week'))
                    : MagazineEditionPeriod::monthly((int) $edition->getAttribute('year'), (int) $edition->getAttribute('month'));
                $articles = NewsPost::query()->whereIn('id', $articleIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $reference = now();
                $additions = [];
                foreach ($articleIds as $id) {
                    $article = $articles->get($id);
                    if ($article === null || isset($byId[$id])) {
                        throw new InvalidArgumentException('Missing or already assigned article.');
                    }
                    $rules->assertEligible($period, MagazineAssignmentMode::Manual, (string) $article->getAttribute('status'), (bool) $article->getAttribute('is_active'), $article->getAttribute('published_at'), $article->getAttribute('scheduled_at'), $reference, $allowOutsidePeriod);
                    $additions[] = new MagazineArticleAssignment($id, $role, ++$last);
                }
                $rules->assertUnique([...$existing, ...$additions]);
                foreach ($additions as $addition) {
                    $row = new MagazineEditionArticle;
                    $row->forceFill(['magazine_edition_id' => $editionId, 'news_post_id' => $addition->newsPostId, 'role' => $addition->role, 'position' => $addition->position, 'assigned_by' => $actorId]);
                    if ($row->save() === false) {
                        throw new RuntimeException('Assignment was cancelled.');
                    }
                }
            }
            $edition->forceFill(['version' => $expectedVersion + 1, 'updated_by' => $actorId]);
            if ($edition->save() === false) {
                throw new RuntimeException('Edition update was cancelled.');
            }
            $edition->refresh();
            $after = $edition->getRawOriginal() + ['assignments' => MagazineEditionArticle::query()->where('magazine_edition_id', $editionId)->orderBy('position')->get()->map(fn (MagazineEditionArticle $row): array => $row->getRawOriginal())->all()];
            $event = new MagazineEditionEvent;
            $event->forceFill(['magazine_edition_id' => $editionId, 'action' => $remove ? 'remove_articles' : 'assign_articles', 'actor_id' => $actorId, 'previous_version' => $expectedVersion, 'new_version' => $expectedVersion + 1, 'before_snapshot' => $before, 'after_snapshot' => $after, 'created_at' => now()]);
            if ($event->save() === false) {
                throw new RuntimeException('Assignment audit was cancelled.');
            }

            return $edition;
        }, 3);
    }
}
