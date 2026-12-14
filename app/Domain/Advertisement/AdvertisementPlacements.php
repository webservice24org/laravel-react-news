<?php

namespace App\Domain\Advertisement;

final class AdvertisementPlacements
{
    /** @return list<array{key: string, label: string, layout: string, available: bool}> */
    public static function choices(): array
    {
        $choices = [];
        foreach (['Home Right Sidebar One', 'Single Page Below Article', 'Below Lead News Grid', 'Category Below Grid', 'Category Home Section Footer', 'Global Header Bottom', 'Global Before Footer', 'Global Below Grid', 'Global Sidebar One', 'Global Sidebar Two'] as $name) {
            $choices[] = ['key' => $name, 'label' => $name, 'layout' => 'legacy', 'available' => true];
        }
        foreach ([
            'magazine_top_one' => 'Magazine — Top banner 1',
            'magazine_top_two' => 'Magazine — Top banner 2',
            'magazine_center' => 'Magazine — Central advertisement',
            'magazine_right_one' => 'Magazine — Right sidebar 1',
            'magazine_right_two' => 'Magazine — Right sidebar 2',
            'magazine_right_three' => 'Magazine — Right sidebar 3',
        ] as $key => $label) {
            $choices[] = ['key' => $key, 'label' => $label, 'layout' => 'magazine', 'available' => true];
        }

        return $choices;
    }

    public static function isReserved(mixed $name): bool
    {
        return is_string($name) && str_starts_with(strtolower(trim($name)), 'magazine_');
    }

    public static function accepts(string $name, ?string $previous = null): bool
    {
        if (! self::isReserved($name)) {
            return true;
        }
        foreach (self::choices() as $choice) {
            if ($choice['layout'] === 'magazine' && $choice['key'] === $name) {
                return $choice['available'] || $previous === $name;
            }
        }

        return false;
    }
}
