<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomepageSetting extends Model
{
    public const SINGLETON_ID = 1;

    public $incrementing = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'active_layout_id' => 'integer',
            'version' => 'integer',
        ];
    }

    /** @return BelongsTo<HomepageLayout, $this> */
    public function activeLayout(): BelongsTo
    {
        return $this->belongsTo(HomepageLayout::class, 'active_layout_id');
    }

    public static function current(): ?self
    {
        return self::query()->find(self::SINGLETON_ID);
    }
}
