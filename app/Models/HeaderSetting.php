<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class HeaderSetting extends Model
{
    protected $fillable = [
        'active_design',
        'is_enabled',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];

    public const DESIGN_ONE = 'design-1';

    public const DESIGN_TWO = 'design-2';

    public static function availableDesigns(): array
    {
        return [
            self::DESIGN_ONE,
            self::DESIGN_TWO,
        ];
    }

    public static function current(): self
    {
        $setting = self::query()->first();

        if ($setting !== null) {
            return $setting;
        }

        return self::query()->create([
            'active_design' => self::DESIGN_ONE,
        ]);
    }

    public static function activeDesign(): string
    {
        return self::current()->active_design;
    }

    public static function isEnabled(): bool
    {
        if (! Schema::hasColumn('header_settings', 'is_enabled')) {
            return true;
        }

        return (bool) self::current()->is_enabled;
    }
}
