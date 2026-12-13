<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use App\Domain\Magazine\MagazineEditionType;
use App\Models\MagazineEdition;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/** Internal read service. Draft records must not be exposed through public routes. */
final class MagazineEditionRepository
{
    /** @return Builder<MagazineEdition> */
    private function owned(): Builder
    {
        return MagazineEdition::query()->whereHas('layout', fn (Builder $query) => $query->where('key', 'magazine-edition'));
    }

    public function findPeriod(MagazineEditionPeriod $period): ?MagazineEdition
    {
        return $this->owned()->where('edition_key', $period->key)->first();
    }

    public function findById(int $id): ?MagazineEdition
    {
        return $this->owned()->whereKey($id)->first();
    }

    /** @return LengthAwarePaginator<int, MagazineEdition> */
    public function paginate(
        ?MagazineEditionType $type = null,
        ?MagazineEditionStatus $status = null,
        ?int $year = null,
        ?int $week = null,
        ?int $calendarYear = null,
        ?int $calendarMonth = null,
        int $perPage = 20,
        int $page = 1,
        ?string $search = null,
    ): LengthAwarePaginator {
        if ($perPage < 1 || $perPage > 100 || $page < 1 || $page > 1000000) {
            throw new InvalidArgumentException('Invalid edition pagination.');
        }
        if ($year !== null && ($year < 1900 || $year > 9998)) {
            throw new InvalidArgumentException('Invalid edition year.');
        }
        if ($week !== null && ($type !== MagazineEditionType::Weekly || $year === null)) {
            throw new InvalidArgumentException('ISO week requires weekly type and ISO year.');
        }
        if (($calendarYear === null) !== ($calendarMonth === null)) {
            throw new InvalidArgumentException('Calendar month requires calendar year.');
        }

        $query = $this->owned();
        if ($type !== null) {
            $query->where('edition_type', $type->value);
        }
        if ($status !== null) {
            $query->where('status', $status->value);
        }
        if ($year !== null) {
            $query->where('year', $year);
        }
        if ($week !== null) {
            $query->where('edition_key', MagazineEditionPeriod::weekly($year, $week)->key);
        }
        if ($calendarYear !== null && $calendarMonth !== null) {
            $period = MagazineEditionPeriod::monthly($calendarYear, $calendarMonth);
            $query->where('period_start', '<', $period->endExclusive->format('Y-m-d'))
                ->where('period_end', '>=', $period->start->format('Y-m-d'));
        }

        if ($search !== null) {
            $search = trim($search);
            if ($search === '' || mb_strlen($search) > 100) {
                throw new InvalidArgumentException('Invalid edition search.');
            }
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function (Builder $group) use ($pattern): void {
                $group->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("edition_key LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        return $query->orderByDesc('period_start')->orderByDesc('id')->paginate($perPage, ['*'], 'page', $page);
    }
}
