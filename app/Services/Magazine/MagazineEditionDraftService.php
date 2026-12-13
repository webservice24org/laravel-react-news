<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use App\Models\MagazineEdition;
use App\Models\MagazineEditionEvent;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/** Internal writer; callers must authorize administrator actions before invocation. */
final class MagazineEditionDraftService
{
    public function ensureDraft(MagazineEditionPeriod $period, ?int $actorId = null): MagazineEdition
    {
        if ($actorId !== null && $actorId < 1) {
            throw new InvalidArgumentException('Invalid edition actor.');
        }

        return DB::transaction(function () use ($period, $actorId): MagazineEdition {
            // Serialize cooperating writers for this layout, including absent edition keys.
            $owner = DB::table('homepage_layouts')->where('key', 'magazine-edition')->lockForUpdate()->first();
            if ($owner === null) {
                throw new RuntimeException('Magazine layout is unavailable.');
            }

            $attributes = MagazineEdition::periodAttributes($period);
            $existing = MagazineEdition::query()->where('edition_key', $period->key)->lockForUpdate()->first();
            if ($existing !== null) {
                $start = $existing->getAttribute('period_start');
                $end = $existing->getAttribute('period_end');
                if ((int) $existing->getAttribute('homepage_layout_id') !== (int) $owner->id
                    || $existing->getAttribute('edition_type') !== $period->type
                    || $existing->getAttribute('year') !== $period->year
                    || $existing->getAttribute('month') !== $period->month
                    || $existing->getAttribute('week') !== $period->week
                    || ! $start instanceof DateTimeInterface
                    || $start->format('Y-m-d') !== $period->start->format('Y-m-d')
                    || ! $end instanceof DateTimeInterface
                    || $end->format('Y-m-d') !== $period->endDate()) {
                    throw new RuntimeException('Existing edition identity is inconsistent.');
                }

                return $existing;
            }

            $edition = new MagazineEdition;
            $edition->forceFill($attributes + [
                'homepage_layout_id' => (int) $owner->id,
                'title' => $period->key,
                'slug' => $period->key,
                'status' => MagazineEditionStatus::Draft,
                'version' => 1,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
            if (! $edition->save()) {
                throw new RuntimeException('Edition creation was cancelled.');
            }

            $event = new MagazineEditionEvent;
            $event->forceFill([
                'magazine_edition_id' => $edition->getKey(),
                'action' => 'create',
                'actor_id' => $actorId,
                'previous_version' => 0,
                'new_version' => 1,
                'before_snapshot' => null,
                'after_snapshot' => $attributes + [
                    'homepage_layout_id' => (int) $owner->id,
                    'title' => $period->key,
                    'slug' => $period->key,
                    'status' => MagazineEditionStatus::Draft->value,
                    'version' => 1,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ],
                'created_at' => now(),
            ]);
            if (! $event->save()) {
                throw new RuntimeException('Edition audit creation was cancelled.');
            }

            return $edition;
        }, 3);
    }
}
