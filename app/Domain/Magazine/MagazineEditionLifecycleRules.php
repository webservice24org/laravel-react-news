<?php

namespace App\Domain\Magazine;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

/** Pure lifecycle planning; this is not publication readiness, authorization or persistence. */
final class MagazineEditionLifecycleRules
{
    public const MAX_VERSION = 4294967295;

    /** @return list<MagazineEditionStatus> */
    public function allowedTargets(MagazineEditionStatus $status): array
    {
        return match ($status) {
            MagazineEditionStatus::Draft => [MagazineEditionStatus::Published],
            MagazineEditionStatus::Published => [MagazineEditionStatus::Archived],
            MagazineEditionStatus::Archived => [MagazineEditionStatus::Published],
        };
    }

    public function assertState(
        MagazineEditionStatus $status,
        int $version,
        ?DateTimeImmutable $publishedAt,
        ?DateTimeImmutable $archivedAt,
        DateTimeImmutable $asOf,
    ): void {
        if ($version < 1 || $version > self::MAX_VERSION) {
            throw new InvalidArgumentException('Invalid edition version.');
        }

        if ($status === MagazineEditionStatus::Draft) {
            if ($publishedAt !== null || $archivedAt !== null) {
                throw new InvalidArgumentException('Draft editions cannot have lifecycle timestamps.');
            }

            return;
        }

        if ($publishedAt === null || $publishedAt > $asOf) {
            throw new InvalidArgumentException('Invalid publication timestamp.');
        }

        if ($status === MagazineEditionStatus::Published) {
            if ($archivedAt !== null) {
                throw new InvalidArgumentException('Published editions cannot have an archive timestamp.');
            }

            return;
        }

        if ($archivedAt === null || $archivedAt < $publishedAt || $archivedAt > $asOf) {
            throw new InvalidArgumentException('Invalid archive timestamp.');
        }
    }

    /**
     * Callers must re-read the edition under its owner/edition locks, supply a trusted server clock,
     * authorize the actor and independently enforce readiness before persisting this projection.
     * The archived-to-published transition restores the original publication instant.
     *
     * @return array{status: MagazineEditionStatus, version: int, published_at: DateTimeImmutable, archived_at: ?DateTimeImmutable}
     */
    public function plan(
        MagazineEditionStatus $status,
        MagazineEditionStatus $target,
        int $version,
        int $expectedVersion,
        ?DateTimeImmutable $publishedAt,
        ?DateTimeImmutable $archivedAt,
        DateTimeImmutable $asOf,
    ): array {
        $this->assertState($status, $version, $publishedAt, $archivedAt, $asOf);

        if ($expectedVersion < 1 || $expectedVersion > self::MAX_VERSION) {
            throw new InvalidArgumentException('Invalid expected edition version.');
        }
        if ($version !== $expectedVersion) {
            throw new DomainException('Stale edition version.');
        }
        if (! in_array($target, $this->allowedTargets($status), true)) {
            throw new DomainException('Unsupported edition lifecycle transition.');
        }
        if ($version === self::MAX_VERSION) {
            throw new DomainException('Edition version limit reached.');
        }

        return [
            'status' => $target,
            'version' => $version + 1,
            'published_at' => $publishedAt ?? $asOf,
            'archived_at' => $target === MagazineEditionStatus::Archived ? $asOf : null,
        ];
    }
}
