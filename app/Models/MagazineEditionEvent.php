<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class MagazineEditionEvent extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'previous_version' => 'integer',
            'new_version' => 'integer',
            'before_snapshot' => 'array',
            'after_snapshot' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<MagazineEdition, $this> */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(MagazineEdition::class, 'magazine_edition_id');
    }
}
