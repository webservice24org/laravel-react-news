@props([
    'ad' => null,
])

@if(($homepageSettings['show_advertisements'] ?? true) && $ad && !\App\Domain\Advertisement\AdvertisementPlacements::isReserved($ad->ad_name ?? null))

    @if($ad->ad_code)

        {!! $ad->ad_code !!}

    @elseif($ad->ad_image)

        <a
            href="{{ $ad->ad_url ?: '#' }}"
            target="_blank"
            rel="noopener sponsored"
            class="block"
        >

            <img
                src="{{ asset('storage/'.$ad->ad_image) }}"
                alt="{{ $ad->ad_name }}"
                class="w-full"
                loading="lazy"
            >

        </a>

    @endif

@endif