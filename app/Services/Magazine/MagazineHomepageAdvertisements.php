<?php

namespace App\Services\Magazine;

use App\Models\Advertisement;
use App\Services\Advertisement\AdvertisementService;
use Illuminate\Support\Facades\Storage;

final class MagazineHomepageAdvertisements
{
    /** @var list<string> */
    private const PLACEMENTS = [
        MagazineTopAdvertisements::ONE,
        MagazineTopAdvertisements::TWO,
        MagazineCenterAdvertisement::NAME,
        MagazineRightAdvertisements::ONE,
        MagazineRightAdvertisements::TWO,
        MagazineRightAdvertisements::THREE,
    ];

    public function __construct(
        private readonly AdvertisementService $advertisements,
        private readonly MagazineTopAdvertisements $projector,
    ) {}

    /**
     * @return array{
     *     top: array<string, array{image: string, url: ?string}>,
     *     center: array{image: string, url: ?string}|null,
     *     right: array<string, array{image: string, url: ?string}>
     * }
     */
    public function resolve(bool $enabled): array
    {
        if (! $enabled) {
            return ['top' => [], 'center' => null, 'right' => []];
        }

        $ads = $this->advertisements->homeSections(self::PLACEMENTS);
        $resolve = function (string $name) use ($ads): ?array {
            $ad = $ads[$name] ?? null;
            if (! $ad instanceof Advertisement || $ad->getAttribute('ad_name') !== $name) {
                return null;
            }

            $banner = $this->projector->project($ad->getAttribute('ad_image'), $ad->getAttribute('ad_url'));
            if ($banner === null || ! Storage::disk('public')->exists($banner['image'])) {
                return null;
            }

            return $banner;
        };

        $top = [];
        foreach ([MagazineTopAdvertisements::ONE, MagazineTopAdvertisements::TWO] as $name) {
            $banner = $resolve($name);
            if ($banner !== null) {
                $top[$name] = $banner;
            }
        }

        $right = [];
        foreach ([MagazineRightAdvertisements::ONE, MagazineRightAdvertisements::TWO, MagazineRightAdvertisements::THREE] as $name) {
            $banner = $resolve($name);
            if ($banner !== null) {
                $right[$name] = $banner;
            }
        }

        return [
            'top' => $top,
            'center' => $resolve(MagazineCenterAdvertisement::NAME),
            'right' => $right,
        ];
    }
}
