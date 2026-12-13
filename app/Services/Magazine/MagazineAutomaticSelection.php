<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineArticleAssignment;
use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineAssignmentRules;
use App\Models\MagazineEditionArticle;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/** Read-only proposal; never an authorization or a write token. */
final class MagazineAutomaticSelection
{
    /**
     * @return array{editionId:int, version:int, asOf:string, limit:int, categoryId:int|null, eligible:int, existing:list<MagazineArticleAssignment>, additions:list<MagazineArticleAssignment>, finalCount:int}
     */
    public function preview(int $editionId, DateTimeInterface $asOf, int $limit = 20, ?int $categoryId = null): array
    {
        if ($editionId < 1 || $limit < 1 || $limit > 100 || ($categoryId !== null && $categoryId < 1)) {
            throw new InvalidArgumentException('Invalid automatic selection filters.');
        }

        $reference = DateTimeImmutable::createFromInterface($asOf);
        $repository = new MagazineEditionRepository;
        $edition = $repository->findById($editionId);
        if ($edition === null) {
            throw new InvalidArgumentException('Magazine edition not found.');
        }

        $rules = new MagazineAssignmentRules;
        $status = $edition->getAttribute('status');
        $rules->assertEditable($status);
        $version = (int) $edition->getAttribute('version');
        $existing = $this->existing($editionId);
        $rules->assertUnique($existing);
        $last = 0;
        foreach ($existing as $assignment) {
            $last = max($last, $assignment->position);
        }

        $candidates = (new MagazineEligibleArticleRepository)->paginate($editionId, $reference, categoryId: $categoryId, perPage: $limit);
        $additions = [];
        foreach ($candidates->items() as $article) {
            $additions[] = new MagazineArticleAssignment((int) $article->getAttribute('id'), MagazineArticleRole::Standard, ++$last);
        }

        $combined = $rules->appendAutomatic($status, $existing, $additions);
        $current = $repository->findById($editionId);
        if ($current === null || $current->getAttribute('status') !== $status || (int) $current->getAttribute('version') !== $version || $this->existing($editionId) != $existing) {
            throw new InvalidArgumentException('Edition changed during preview. Refresh and retry.');
        }

        return [
            'editionId' => $editionId,
            'version' => $version,
            'asOf' => $reference->format(DATE_ATOM),
            'limit' => $limit,
            'categoryId' => $categoryId,
            'eligible' => $candidates->total(),
            'existing' => $existing,
            'additions' => $additions,
            'finalCount' => count($combined),
        ];
    }

    /** @return list<MagazineArticleAssignment> */
    private function existing(int $editionId): array
    {
        $result = [];
        foreach (MagazineEditionArticle::query()->where('magazine_edition_id', $editionId)->orderBy('position')->get() as $row) {
            $result[] = new MagazineArticleAssignment((int) $row->getAttribute('news_post_id'), $row->getAttribute('role'), (int) $row->getAttribute('position'));
        }

        return $result;
    }
}
