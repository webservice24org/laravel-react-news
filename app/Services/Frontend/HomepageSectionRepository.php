<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Models\HomepageLayout;
use App\Models\HomeSection;
use Illuminate\Database\Eloquent\Builder;

final class HomepageSectionRepository
{
    public function layoutId(HomepageLayoutKey $key): int
    {
        return (int) HomepageLayout::query()->where('key', $key->value)->firstOrFail()->getKey();
    }

    /** @return Builder<HomeSection> */
    public function forAdmin(HomepageLayoutKey $key): Builder
    {
        return HomeSection::query()
            ->where('homepage_layout_id', $this->layoutId($key))
            ->orderBy('order')
            ->orderBy('id');
    }

    /** @return Builder<HomeSection> */
    public function forPublic(HomepageLayoutKey $key): Builder
    {
        return $this->forAdmin($key)->where('status', true);
    }
}
