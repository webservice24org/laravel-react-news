<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineArticleAssignment;
use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineAssignmentRules;
use App\Models\MagazineEdition;
use App\Models\MagazineEditionArticle;
use App\Models\MagazineEditionEvent;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/** Internal writer; HTTP authorization and audit reader integration are separate phases. */
final class MagazineEditorialOrdering
{
    /**
     * @param  array<array-key, mixed>|null  $orderedArticleIds  Complete ordered news ID list, or null for role-only edits.
     * @param  array<array-key, mixed>  $roles  Map of news IDs to MagazineArticleRole values.
     */
    public function update(int $editionId, int $expectedVersion, int $actorId, ?array $orderedArticleIds = null, array $roles = []): MagazineEdition
    {
        if ($editionId < 1 || $expectedVersion < 1 || $expectedVersion > 4294967295 || $actorId < 1 || count($roles) > 10000) {
            throw new InvalidArgumentException('Invalid editorial request.');
        }
        if ($orderedArticleIds !== null) {
            if (array_is_list($orderedArticleIds) === false || count($orderedArticleIds) > 10000) {
                throw new InvalidArgumentException('Invalid ordered list.');
            }
            $seen = [];
            foreach ($orderedArticleIds as $id) {
                if (is_int($id) === false || $id < 1 || isset($seen[$id])) {
                    throw new InvalidArgumentException('Invalid or duplicate article identity.');
                }
                $seen[$id] = true;
            }
        }
        foreach ($roles as $id => $role) {
            if (is_int($id) === false || $id < 1 || ($role instanceof MagazineArticleRole) === false) {
                throw new InvalidArgumentException('Invalid editorial role change.');
            }
        }

        return DB::transaction(function () use ($editionId, $expectedVersion, $actorId, $orderedArticleIds, $roles): MagazineEdition {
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
            if ($rows->count() > 10000) {
                throw new InvalidArgumentException('Edition exceeds editorial ordering limit.');
            }
            $byId = [];
            $existing = [];
            $slots = [];
            $occupied = [];
            foreach ($rows as $row) {
                $id = (int) $row->getAttribute('news_post_id');
                $position = (int) $row->getAttribute('position');
                $byId[$id] = $row;
                $slots[] = $position;
                $occupied[$position] = true;
                $existing[] = new MagazineArticleAssignment($id, $row->getAttribute('role'), $position);
            }
            $rules->assertUnique($existing);
            $order = $orderedArticleIds ?? array_keys($byId);
            if (count($order) !== count($byId) || array_diff($order, array_keys($byId)) !== [] || array_diff(array_keys($roles), array_keys($byId)) !== []) {
                throw new InvalidArgumentException('Article list or role targets do not match the edition.');
            }
            $changes = [];
            $planned = [];
            foreach ($order as $index => $id) {
                $row = $byId[$id];
                $role = $roles[$id] ?? $row->getAttribute('role');
                $position = $slots[$index];
                $planned[] = new MagazineArticleAssignment($id, $role, $position);
                if ($position !== (int) $row->getAttribute('position') || $role !== $row->getAttribute('role')) {
                    $changes[$id] = ['position' => $position, 'role' => $role];
                }
            }
            $rules->assertUnique($planned);
            if ($changes === []) {
                return $edition;
            }
            if ($expectedVersion === 4294967295) {
                throw new InvalidArgumentException('Edition version exhausted.');
            }
            $before = $edition->getRawOriginal() + ['assignments' => $rows->map(fn (MagazineEditionArticle $row): array => $row->getRawOriginal())->all()];
            // Reserve unused positive slots, not max(position)+offset; this also works at UINT32_MAX.
            $temporary = 1;
            foreach ($changes as $id => $change) {
                $row = $byId[$id];
                if ($change['position'] === (int) $row->getAttribute('position')) {
                    continue;
                }
                while (isset($occupied[$temporary])) {
                    $temporary++;
                }
                $occupied[$temporary] = true;
                if (DB::table('magazine_edition_articles')->where('magazine_edition_id', $editionId)->where('id', $row->getKey())->update(['position' => $temporary]) !== 1) {
                    throw new RuntimeException('Temporary position update failed.');
                }
            }
            foreach ($changes as $id => $change) {
                $row = $byId[$id];
                if (DB::table('magazine_edition_articles')->where('magazine_edition_id', $editionId)->where('id', $row->getKey())->update(['position' => $change['position'], 'role' => $change['role']->value, 'updated_at' => now()]) !== 1) {
                    throw new RuntimeException('Editorial update failed.');
                }
            }
            $edition->forceFill(['version' => $expectedVersion + 1, 'updated_by' => $actorId]);
            if ($edition->save() === false) {
                throw new RuntimeException('Edition update was cancelled.');
            }
            $edition->refresh();
            $after = $edition->getRawOriginal() + ['assignments' => MagazineEditionArticle::query()->where('magazine_edition_id', $editionId)->orderBy('position')->get()->map(fn (MagazineEditionArticle $row): array => $row->getRawOriginal())->all()];
            $event = new MagazineEditionEvent;
            $event->forceFill(['magazine_edition_id' => $editionId, 'action' => 'update_editorial', 'actor_id' => $actorId, 'previous_version' => $expectedVersion, 'new_version' => $expectedVersion + 1, 'before_snapshot' => $before, 'after_snapshot' => $after, 'created_at' => now()]);
            if ($event->save() === false) {
                throw new RuntimeException('Editorial audit was cancelled.');
            }

            return $edition;
        }, 3);
    }
}
