<?php

namespace App\Domain\Magazine;

use DateTimeInterface;
use InvalidArgumentException;

/** Pure rules for one edition; callers must revalidate under an edition lock before writing. */
final class MagazineAssignmentRules
{
    public function assertEditable(MagazineEditionStatus $status): void
    {
        if ($status !== MagazineEditionStatus::Draft) {
            throw new InvalidArgumentException('Only draft editions may be edited.');
        }
    }

    public function assertEligible(
        MagazineEditionPeriod $period,
        MagazineAssignmentMode $mode,
        string $status,
        bool $active,
        ?DateTimeInterface $publishedAt,
        ?DateTimeInterface $scheduledAt,
        DateTimeInterface $asOf,
        bool $allowOutsidePeriod = false,
    ): void {
        if ($mode === MagazineAssignmentMode::Automatic && $allowOutsidePeriod) {
            throw new InvalidArgumentException('Automatic selection cannot override the period.');
        }

        if ($status !== 'published' || $active === false || $publishedAt === null || $publishedAt > $asOf || ($scheduledAt !== null && $scheduledAt > $asOf)) {
            throw new InvalidArgumentException('Article is not eligible for assignment.');
        }

        if ($period->contains($publishedAt) === false && ($mode !== MagazineAssignmentMode::Manual || $allowOutsidePeriod === false)) {
            throw new InvalidArgumentException('Article publication is outside the edition period.');
        }
    }

    /** @param  list<MagazineArticleAssignment>  $assignments */
    public function assertUnique(array $assignments): void
    {
        $articles = [];
        $positions = [];
        foreach ($assignments as $assignment) {
            if (isset($articles[$assignment->newsPostId]) || isset($positions[$assignment->position])) {
                throw new InvalidArgumentException('Duplicate article or position within an edition.');
            }

            $articles[$assignment->newsPostId] = true;
            $positions[$assignment->position] = true;
        }
    }

    /**
     * Existing assignments are authoritative, including their roles and positions.
     * This validates structural additions only; each new article must also pass assertEligible.
     *
     * @param  list<MagazineArticleAssignment>  $existing
     * @param  list<MagazineArticleAssignment>  $additions
     * @return list<MagazineArticleAssignment>
     */
    public function appendAutomatic(MagazineEditionStatus $status, array $existing, array $additions): array
    {
        $this->assertEditable($status);
        $this->assertUnique([...$existing, ...$additions]);
        $last = 0;
        foreach ($existing as $assignment) {
            $last = max($last, $assignment->position);
        }

        foreach ($additions as $assignment) {
            if ($assignment->position <= $last || $assignment->role !== MagazineArticleRole::Standard) {
                throw new InvalidArgumentException('Automatic additions must append standard articles in increasing position order.');
            }

            $last = $assignment->position;
        }

        return [...$existing, ...$additions];
    }
}
