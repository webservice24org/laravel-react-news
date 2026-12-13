<?php

namespace App\Services\Magazine;

use App\Services\Advertisement\AdvertisementService;
use Illuminate\Support\Facades\Storage;

final class MagazineTopAdvertisements
{
    public const ONE = 'magazine_top_one';

    public const TWO = 'magazine_top_two';

    public function __construct(private AdvertisementService $advertisements) {}

    /** @return array<string, array{image: string, url: ?string}> */
    public function resolve(bool $enabled): array
    {
        if (! $enabled) {
            return [];
        }

        $result = [];
        foreach ([self::ONE, self::TWO] as $name) {
            $ad = $this->advertisements->homeSection($name);
            if ($ad === null || $ad->getAttribute('ad_name') !== $name) {
                continue;
            }
            $banner = $this->project($ad->getAttribute('ad_image'), $ad->getAttribute('ad_url'));
            if ($banner !== null && Storage::disk('public')->exists($banner['image'])) {
                $result[$name] = $banner;
            }
        }

        return $result;
    }

    /** @return array{image: string, url: ?string}|null */
    public function project(mixed $image, mixed $url): ?array
    {
        if (! is_string($image) || preg_match('~\Aads/[A-Za-z0-9_-]{1,180}\.(?:jpe?g|png|webp|gif)\z~iD', $image) !== 1 || ! str_starts_with($image, 'ads/')) {
            return null;
        }

        return ['image' => $image, 'url' => $this->safeUrl($url)];
    }

    private function safeUrl(mixed $url): ?string
    {
        if (! is_string($url) || strlen($url) > 255 || preg_match('~[\x00-\x20\x7f\\\\]~', $url) !== 0 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $parts = parse_url($url);
        if ($parts === false || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return $url;
    }
}
