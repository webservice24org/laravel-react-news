<?php

namespace App\Services\Magazine;

use App\Services\Advertisement\AdvertisementService;
use Illuminate\Support\Facades\Storage;

final class MagazineRightAdvertisements
{
    public const ONE = 'magazine_right_one';

    public const TWO = 'magazine_right_two';

    public const THREE = 'magazine_right_three';

    public function __construct(private AdvertisementService $advertisements, private MagazineTopAdvertisements $projector) {}

    /** @return array<string, array{image: string, url: ?string}> */
    public function resolve(bool $enabled): array
    {
        if (! $enabled) {
            return [];
        }

        $result = [];
        foreach ([self::ONE, self::TWO, self::THREE] as $name) {
            $ad = $this->advertisements->homeSection($name);
            if ($ad === null || $ad->getAttribute('ad_name') !== $name) {
                continue;
            }
            $banner = $this->projector->project($ad->getAttribute('ad_image'), $ad->getAttribute('ad_url'));
            if ($banner !== null && Storage::disk('public')->exists($banner['image'])) {
                $result[$name] = $banner;
            }
        }

        return $result;
    }
}
