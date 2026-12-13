<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeadDesignSetting extends Model
{
    public const DESIGN_ONE = 'design-1';

    public const DESIGN_TWO = 'design-2';

    protected $fillable = [
        'active_design',
    ];

    public static function availableDesigns(): array
    {
        return [
            self::DESIGN_ONE,
            self::DESIGN_TWO,
        ];
    }

    public static function current(): self
    {
        $setting = static::query()->first();

        if ($setting !== null) {
            return $setting;
        }

        return static::query()->create([
            'active_design' => self::DESIGN_ONE,
        ]);
    }

    public static function activeDesign(): string
    {
        $design = static::current()->active_design;

        return in_array(
            $design,
            self::availableDesigns(),
            true
        )
            ? $design
            : self::DESIGN_ONE;
    }
}
