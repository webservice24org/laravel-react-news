@if (($homepageSettings['show_advertisements'] ?? true) && ($section->advertisement ?? null) && !\App\Domain\Advertisement\AdvertisementPlacements::isReserved($section->advertisement->ad_name ?? null))
    <div class="max-w-7xl mx-auto py-6">
        @include('frontend.components.advertisement', ['ad' => $section->advertisement])
    </div>
@endif
