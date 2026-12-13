<?php

namespace App\Http\Controllers\Frontend;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Domain\Homepage\HomepageLayoutRegistry;
use App\Domain\Magazine\MagazineEditionType;
use App\Services\Frontend\ClassicHomepageDataProvider;
use App\Services\Frontend\HomepageLayoutConfiguration;
use App\Services\Frontend\HomepageLayoutResolver;
use App\Services\Magazine\MagazineCenterAdvertisement;
use App\Services\Magazine\MagazineEditionNavigation;
use App\Services\Magazine\MagazineHomepageDataResolver;
use App\Services\Magazine\MagazineNavigation;
use App\Services\Magazine\MagazineRightAdvertisements;
use App\Services\Magazine\MagazineTopAdvertisements;
use DateTimeImmutable;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class HomeController extends BaseFrontendController
{
    public function index()
    {
        $layout = app(HomepageLayoutResolver::class)->resolve();

        $magazineEnabled = config('magazine.public_homepage_enabled') === true;
        $magazineRequested = $layout->key === HomepageLayoutKey::MagazineEdition && $magazineEnabled;

        if ($layout->key === HomepageLayoutKey::SimpleMagazine) {
            try {
                $simpleMagazineSettings = app(HomepageLayoutConfiguration::class)->resolve($layout->key);
            } catch (InvalidArgumentException) {
                Log::warning('Invalid stored Simple Magazine homepage configuration; Classic fallback used.');
                $simpleMagazineSettings = null;
            }

            if ($simpleMagazineSettings !== null) {
                $shared = $this->frontend([
                    'homepageSettings' => $simpleMagazineSettings,
                    'magazineNavigation' => $simpleMagazineSettings['show_category_navigation']
                        ? app(MagazineNavigation::class)->resolve(url()->current())
                        : [],
                    'magazineTopBanners' => app(MagazineTopAdvertisements::class)->resolve($simpleMagazineSettings['show_advertisements']),
                    'simpleMagazineRightBanners' => app(MagazineRightAdvertisements::class)->resolve($simpleMagazineSettings['show_advertisements']),
                ]);

                if ($this->layoutStillSelected($layout->key, $simpleMagazineSettings)) {
                    return response()->view($layout->view, $shared, 200, ['Cache-Control' => 'private, no-store, max-age=0']);
                }
            }
        }
        if ($magazineRequested) {
            $configuredType = config('magazine.public_homepage_type');
            $type = is_string($configuredType) ? MagazineEditionType::tryFrom($configuredType) : null;
            if ($type !== null) {
                try {
                    $magazineSettings = app(HomepageLayoutConfiguration::class)->resolve($layout->key);
                } catch (InvalidArgumentException) {
                    Log::warning('Invalid stored Magazine homepage configuration; Classic fallback used.');
                    $magazineSettings = null;
                }
                if ($magazineSettings !== null) {
                    $shared = $this->frontend([
                        'homepageSettings' => $magazineSettings,
                        'magazineEditionLinks' => app(MagazineEditionNavigation::class)->catalog(DateTimeImmutable::createFromInterface(now())),
                        'magazineNavigation' => app(MagazineNavigation::class)->resolve(url()->current()),
                        'magazineTopBanners' => app(MagazineTopAdvertisements::class)->resolve($magazineSettings['show_advertisements']),
                        'magazineCenterBanner' => app(MagazineCenterAdvertisement::class)->resolve($magazineSettings['show_advertisements']),
                        'magazineRightBanners' => app(MagazineRightAdvertisements::class)->resolve($magazineSettings['show_advertisements']),
                        'latestTickerNews' => $magazineSettings['show_ticker'] ? $this->newsService->getLatestTickerNews(10) : collect(),
                    ]);
                    $magazine = app(MagazineHomepageDataResolver::class)->resolve($type, DateTimeImmutable::createFromInterface(now()));
                    if ($magazine !== null && $this->layoutStillSelected($layout->key, $magazineSettings)) {
                        return response()->view($layout->view, array_merge($shared, [
                            'magazine' => $magazine['data'],
                            'magazineSource' => $magazine['source'],
                        ]), 200, ['Cache-Control' => 'private, no-store, max-age=0']);
                    }
                }
            }
        }

        // An unavailable or disabled Magazine layout always uses Classic configuration.
        if ($layout->key !== HomepageLayoutKey::ClassicNews) {
            $layout = app(HomepageLayoutRegistry::class)->default();
        }

        try {
            $settings = app(HomepageLayoutConfiguration::class)->resolve($layout->key);
        } catch (InvalidArgumentException) {
            // A corrupt stored setting must not expose optional content or take down the homepage.
            // Do not repair the database or log the untrusted setting payload on a public request.
            Log::warning('Invalid stored Classic News homepage configuration; optional content suppressed.');
            $settings = ['show_ticker' => false, 'show_lead' => false, 'show_advertisements' => false];
        }

        $data = $this->frontend(array_merge(
            app(ClassicHomepageDataProvider::class)->data($settings),
            ['homepageSettings' => $settings]
        ));

        if ($magazineEnabled) {
            return response()->view($layout->view, $data, 200, ['Cache-Control' => 'private, no-store, max-age=0']);
        }

        return view($layout->view, $data);
    }

    /** @param  array<string, bool>  $settings */
    private function layoutStillSelected(HomepageLayoutKey $key, array $settings): bool
    {
        if (app(HomepageLayoutResolver::class)->resolve()->key !== $key) {
            return false;
        }

        try {
            return app(HomepageLayoutConfiguration::class)->resolve($key) === $settings;
        } catch (InvalidArgumentException) {
            return false;
        }
    }
}
