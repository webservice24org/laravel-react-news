<?php

namespace App\Services\Magazine;

use App\Services\Advertisement\AdvertisementService;
use Illuminate\Support\Facades\Storage;

final class MagazineCenterAdvertisement
{
    public const NAME = 'magazine_center';

    public function __construct(private AdvertisementService $advertisements, private MagazineTopAdvertisements $projector) {}

    /** @return array{image: string, url: ?string}|null */
    public function resolve(bool $enabled): ?array
    {
        if (! $enabled) {
            return null;
        }

        $ad = $this->advertisements->homeSection(self::NAME);
        if ($ad === null || $ad->getAttribute('ad_name') !== self::NAME) {
            return null;
        }
        $banner = $this->projector->project($ad->getAttribute('ad_image'), $ad->getAttribute('ad_url'));
        if ($banner === null || ! Storage::disk('public')->exists($banner['image'])) {
            return null;
        }

        return $banner;
    }
}
