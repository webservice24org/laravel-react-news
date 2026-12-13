<?php

namespace App\Http\Controllers\Frontend;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Services\Frontend\HomepageLayoutConfiguration;
use App\Services\Frontend\HomepageLayoutResolver;
use App\Services\Magazine\MagazineCenterAdvertisement;
use App\Services\Magazine\MagazineEditionNavigation;
use App\Services\Magazine\MagazineNavigation;
use App\Services\Magazine\MagazineRightAdvertisements;
use App\Services\Magazine\MagazineTopAdvertisements;
use DateTimeImmutable;
use Illuminate\Http\Response;
use InvalidArgumentException;

final class MagazineEditionPageController extends BaseFrontendController
{
    public function show(string $editionKey): Response
    {
        $headers = ['Cache-Control' => 'private, no-store, max-age=0', 'X-Robots-Tag' => 'noindex, nofollow'];
        $layout = app(HomepageLayoutResolver::class)->resolve();
        if (config('magazine.public_homepage_enabled') !== true || $layout->key !== HomepageLayoutKey::MagazineEdition) {
            return response('Not Found', 404, $headers);
        }
        try {
            $settings = app(HomepageLayoutConfiguration::class)->resolve($layout->key);
        } catch (InvalidArgumentException) {
            return response('Not Found', 404, $headers);
        }
        $clock = DateTimeImmutable::createFromInterface(now());
        $navigation = app(MagazineEditionNavigation::class);
        $shared = $this->frontend([
            'homepageSettings' => $settings,
            'magazineNavigation' => app(MagazineNavigation::class)->resolve(url()->current()),
            'magazineTopBanners' => app(MagazineTopAdvertisements::class)->resolve($settings['show_advertisements']),
            'magazineCenterBanner' => app(MagazineCenterAdvertisement::class)->resolve($settings['show_advertisements']),
            'magazineRightBanners' => app(MagazineRightAdvertisements::class)->resolve($settings['show_advertisements']),
            'magazineEditionLinks' => $navigation->catalog($clock),
            'latestTickerNews' => $settings['show_ticker'] ? $this->newsService->getLatestTickerNews(10) : collect(),
        ]);
        $data = $navigation->find($editionKey, $clock);
        try {
            if ($this->magazineDisabled() || app(HomepageLayoutResolver::class)->resolve()->key !== HomepageLayoutKey::MagazineEdition || app(HomepageLayoutConfiguration::class)->resolve(HomepageLayoutKey::MagazineEdition) !== $settings) {
                return response('Not Found', 404, $headers);
            }
        } catch (InvalidArgumentException) {
            return response('Not Found', 404, $headers);
        }
        if ($data === null) {
            return response()->view('frontend.homepages.magazine-unavailable', $shared, 404, $headers);
        }

        unset($headers['X-Robots-Tag']);

        return response()->view($layout->view, array_merge($shared, ['magazine' => $data, 'magazineSource' => 'historical']), 200, $headers);
    }

    private function magazineDisabled(): bool
    {
        return config('magazine.public_homepage_enabled') !== true;
    }
}
