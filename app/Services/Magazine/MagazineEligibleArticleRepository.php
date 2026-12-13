<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineAssignmentMode;
use App\Domain\Magazine\MagazineAssignmentRules;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionType;
use App\Models\NewsPost;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Internal read-only discovery; callers must authorize access and revalidate before assignment. */
final class MagazineEligibleArticleRepository
{
    /** @return LengthAwarePaginator<int, NewsPost> */
    public function paginate(
        int $editionId,
        DateTimeInterface $asOf,
        MagazineAssignmentMode $mode = MagazineAssignmentMode::Automatic,
        bool $allowOutsidePeriod = false,
        ?string $search = null,
        ?int $categoryId = null,
        int $perPage = 20,
        int $page = 1,
    ): LengthAwarePaginator {
        if ($editionId < 1 || ($categoryId !== null && $categoryId < 1) || $perPage < 1 || $perPage > 100 || $page < 1 || $page > 1000000) {
            throw new InvalidArgumentException('Invalid candidate filters.');
        }
        if ($mode === MagazineAssignmentMode::Automatic && $allowOutsidePeriod) {
            throw new InvalidArgumentException('Automatic selection cannot override the period.');
        }
        if ($search !== null && (mb_strlen($search) > 200 || preg_match('/[\x00-\x1f\x7f]/', $search) === 1)) {
            throw new InvalidArgumentException('Invalid candidate search.');
        }

        $edition = (new MagazineEditionRepository)->findById($editionId);
        if ($edition === null) {
            throw new InvalidArgumentException('Magazine edition not found.');
        }
        $rules = new MagazineAssignmentRules;
        $rules->assertEditable($edition->getAttribute('status'));
        $period = $edition->getAttribute('edition_type') === MagazineEditionType::Weekly
            ? MagazineEditionPeriod::weekly((int) $edition->getAttribute('year'), (int) $edition->getAttribute('week'))
            : MagazineEditionPeriod::monthly((int) $edition->getAttribute('year'), (int) $edition->getAttribute('month'));
        // Persisted news timestamps use the application's Asia/Dhaka wall-clock convention.
        if (config('app.timezone') !== 'Asia/Dhaka') {
            throw new InvalidArgumentException('Unexpected news timestamp timezone.');
        }
        $reference = DateTimeImmutable::createFromInterface($asOf)->setTimezone(new DateTimeZone('Asia/Dhaka'));
        $cutoff = $reference->format('Y-m-d H:i:s');
        $assigned = DB::table('magazine_edition_articles')->select('news_post_id')->where('magazine_edition_id', $editionId);
        $query = NewsPost::query()
            ->where('status', 'published')
            ->where('is_active', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $cutoff)
            ->where(function (Builder $query) use ($cutoff): void {
                $query->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', $cutoff);
            })
            ->whereNotIn('news_posts.id', $assigned);

        if ($allowOutsidePeriod === false) {
            $query->where('published_at', '>=', $period->start->format('Y-m-d H:i:s'))
                ->where('published_at', '<', $period->endExclusive->format('Y-m-d H:i:s'));
        }
        if ($categoryId !== null) {
            $query->whereHas('categories', fn (Builder $query) => $query->where('categories.id', $categoryId));
        }
        if ($search !== null && trim($search) !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($search)).'%';
            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("news_title LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("slug LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $result = $query->orderByDesc('published_at')->orderByDesc('news_posts.id')->paginate($perPage, ['news_posts.id', 'news_title', 'slug', 'news_thumbnail', 'published_at', 'scheduled_at', 'status', 'is_active'], 'page', $page);
        foreach ($result->items() as $article) {
            $rules->assertEligible($period, $mode, (string) $article->getAttribute('status'), (bool) $article->getAttribute('is_active'), $article->getAttribute('published_at'), $article->getAttribute('scheduled_at'), $reference, $allowOutsidePeriod);
        }

        return $result;
    }
}
