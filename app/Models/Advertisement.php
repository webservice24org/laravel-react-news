<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Advertisement extends Model
{
    use HasFactory;

    protected $fillable = [
        'ad_name',
        'ad_image',
        'ad_url',
        'ad_code',
        'is_global',
        'status',
    ];

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'advertisement_category');
    }

    public function subCategories()
    {
        return $this->belongsToMany(SubCategory::class, 'advertisement_sub_category');
    }

    protected static function booted()
    {
        static::deleting(function ($ad) {
            $ad->categories()->detach();
            $ad->subCategories()->detach();
        });
    }

    /**
     * Scope active advertisements.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true);
    }
}
