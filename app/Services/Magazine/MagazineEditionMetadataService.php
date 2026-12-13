<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineEditionStatus;
use App\Models\MagazineEdition;
use App\Models\MagazineEditionEvent;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

/** Internal writer: HTTP callers must authorize the actor before invocation. */
final class MagazineEditionMetadataService
{
    /** @param  array<string, mixed>  $metadata */
    public function update(int $editionId, int $expectedVersion, array $metadata, int $actorId): MagazineEdition
    {
        if ($editionId < 1 || $expectedVersion < 1 || $actorId < 1) {
            throw new InvalidArgumentException('Invalid edition, version or actor.');
        }
        $patch = $this->validate($metadata);

        return DB::transaction(function () use ($editionId, $expectedVersion, $patch, $actorId): MagazineEdition {
            // Follow the same owner-first lock order as automatic generation.
            $owner = DB::table('homepage_layouts')->where('key', 'magazine-edition')->lockForUpdate()->first();
            if ($owner === null) {
                throw new RuntimeException('Magazine layout is unavailable.');
            }
            $edition = MagazineEdition::query()->where('homepage_layout_id', (int) $owner->id)->whereKey($editionId)->lockForUpdate()->firstOrFail();
            if ($edition->getAttribute('version') !== $expectedVersion) {
                throw new DomainException('Stale edition version.');
            }
            if (User::query()->whereKey($actorId)->exists() === false) {
                throw new InvalidArgumentException('Invalid edition actor.');
            }

            $changes = [];
            foreach ($patch as $field => $value) {
                if ($edition->getAttribute($field) !== $value) {
                    $changes[$field] = $value;
                }
            }
            if ($changes === []) {
                return $edition;
            }
            if (isset($changes['slug'])) {
                if ($edition->getAttribute('status') !== MagazineEditionStatus::Draft) {
                    throw new DomainException('Published or archived edition slug is immutable.');
                }
                $slug = $changes['slug'];
                // Reserve every canonical generation identity for its own edition.
                if ($slug !== $edition->getAttribute('edition_key') && preg_match('/\A(?:weekly-[0-9]{4}-w[0-9]{2}|monthly-[0-9]{4}-[0-9]{2})\z/', $slug) === 1) {
                    throw new InvalidArgumentException('Slug is reserved for automatic edition generation.');
                }
                if (MagazineEdition::query()->where('slug', $slug)->where('id', '<>', $editionId)->exists()) {
                    throw new DomainException('Edition slug already exists.');
                }
            }
            if (isset($changes['cover_image']) && Storage::disk('public')->exists($changes['cover_image']) === false) {
                throw new InvalidArgumentException('Cover image does not exist.');
            }
            if ($expectedVersion >= 4294967295) {
                throw new DomainException('Edition version limit reached.');
            }

            $before = $edition->getRawOriginal();
            $edition->forceFill($changes + ['version' => $expectedVersion + 1, 'updated_by' => $actorId]);
            if ($edition->save() === false) {
                throw new RuntimeException('Edition metadata update was cancelled.');
            }
            $edition->refresh();

            $event = new MagazineEditionEvent;
            $event->forceFill([
                'magazine_edition_id' => $editionId,
                'action' => 'update_metadata',
                'actor_id' => $actorId,
                'previous_version' => $expectedVersion,
                'new_version' => $expectedVersion + 1,
                'before_snapshot' => $before,
                'after_snapshot' => $edition->getRawOriginal(),
                'created_at' => now(),
            ]);
            if ($event->save() === false) {
                throw new RuntimeException('Edition metadata audit was cancelled.');
            }

            return $edition;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, string|null>
     */
    private function validate(array $metadata): array
    {
        $patch = [];
        foreach ($metadata as $field => $value) {
            if (in_array($field, ['title', 'slug', 'description', 'cover_image'], true) === false) {
                throw new InvalidArgumentException('Unsupported edition metadata field.');
            }
            if ($value === null && in_array($field, ['description', 'cover_image'], true)) {
                $patch[$field] = null;

                continue;
            }
            if (is_string($value) === false || mb_check_encoding($value, 'UTF-8') === false) {
                throw new InvalidArgumentException('Invalid edition metadata value.');
            }
            $value = trim($value);
            if ($field === 'title' && ($value === '' || mb_strlen($value) > 255 || preg_match('/[\x00-\x1F\x7F]/', $value) === 1)) {
                throw new InvalidArgumentException('Invalid edition title.');
            }
            if ($field === 'slug' && (strlen($value) > 191 || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $value) !== 1)) {
                throw new InvalidArgumentException('Invalid edition slug.');
            }
            if ($field === 'description' && (strlen($value) > 60000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) === 1)) {
                throw new InvalidArgumentException('Invalid edition description.');
            }
            if ($field === 'cover_image' && (strlen($value) > 255 || preg_match('/\Amagazine-covers\/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)\z/i', $value) !== 1 || str_starts_with($value, 'magazine-covers/') === false)) {
                throw new InvalidArgumentException('Invalid edition cover image reference.');
            }
            $patch[$field] = $value;
        }

        return $patch;
    }
}
