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
            // Older local Simple Magazine rows may carry the classic ticker setting.
            // This layout has no ticker, so ignore that legacy key without exposing it as a control.
            if ($key === HomepageLayoutKey::SimpleMagazine && $name === 'show_ticker') {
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
