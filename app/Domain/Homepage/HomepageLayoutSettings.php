<?php

namespace App\Domain\Homepage;

use InvalidArgumentException;

final class HomepageLayoutSettings
{
    /** @return array<string, bool> */
    public function defaults(HomepageLayoutKey $key): array
    {
        return match ($key) {
            HomepageLayoutKey::ClassicNews => ['show_ticker' => true, 'show_lead' => true, 'show_advertisements' => true],
            HomepageLayoutKey::MagazineEdition => ['show_ticker' => false, 'show_category_navigation' => true, 'show_edition_selector' => true, 'show_advertisements' => true],
            HomepageLayoutKey::SimpleMagazine => ['show_category_navigation' => true, 'show_advertisements' => true],
        };
    }

    /**
     * @param  array<array-key, mixed>  $settings
     * @return array<string, bool>
     */
    public function resolve(HomepageLayoutKey $key, array $settings): array
    {
        $defaults = $this->defaults($key);
        foreach ($settings as $name => $value) {
            // Older local Simple Magazine rows may contain settings copied from other layouts.
            // Ignore only known layout-specific keys that Simple Magazine does not use.
            if ($key === HomepageLayoutKey::SimpleMagazine && in_array($name, ['show_ticker', 'show_lead', 'show_edition_selector'], true)) {
                continue;
            }

            if (! array_key_exists($name, $defaults) || ! is_bool($value)) {
                throw new InvalidArgumentException('Invalid homepage setting: '.$name);
            }
            $defaults[$name] = $value;
        }

        return $defaults;
    }
}
