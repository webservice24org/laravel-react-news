<?php

namespace App\Models;

use App\Domain\Magazine\MagazineArticleRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class MagazineEditionArticle extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['role' => MagazineArticleRole::class, 'position' => 'integer'];
    }

    /** @return BelongsTo<MagazineEdition, $this> */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(MagazineEdition::class, 'magazine_edition_id');
    }

    /** @return BelongsTo<NewsPost, $this> */
    public function newsPost(): BelongsTo
    {
        return $this->belongsTo(NewsPost::class);
    }
}
