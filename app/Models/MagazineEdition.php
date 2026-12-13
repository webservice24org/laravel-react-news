<?php

namespace App\Models;

use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use App\Domain\Magazine\MagazineEditionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class MagazineEdition extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'edition_type' => MagazineEditionType::class,
            'status' => MagazineEditionStatus::class,
            'year' => 'integer',
            'month' => 'integer',
            'week' => 'integer',
            'version' => 'integer',
            'period_start' => 'immutable_date',
            'period_end' => 'immutable_date',
            'published_at' => 'immutable_datetime',
            'archived_at' => 'immutable_datetime',
        ];
    }

    /** @return array<string, int|string|null> */
    public static function periodAttributes(MagazineEditionPeriod $period): array
    {
        return [
            'edition_type' => $period->type->value,
            'edition_key' => $period->key,
            'year' => $period->year,
            'month' => $period->month,
            'week' => $period->week,
            'period_start' => $period->start->format('Y-m-d'),
            'period_end' => $period->endDate(),
        ];
    }

    /** @return BelongsTo<HomepageLayout, $this> */
    public function layout(): BelongsTo
    {
        return $this->belongsTo(HomepageLayout::class, 'homepage_layout_id');
    }

    /** @return HasMany<MagazineEditionArticle, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(MagazineEditionArticle::class)->orderBy('position');
    }

    /** @return HasMany<MagazineEditionEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(MagazineEditionEvent::class)->orderBy('new_version');
    }
}
