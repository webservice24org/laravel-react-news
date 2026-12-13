@props([

    'ad'=>null,

    'height'=>'h-48',

])

@if($ad)

    @if($ad->ad_code)

        <div class="overflow-hidden rounded-lg">

            {!! $ad->ad_code !!}

        </div>

    @else

        <a
            href="{{ $ad->ad_url ?: '#' }}"
            target="_blank"
            rel="noopener noreferrer"
            class="block overflow-hidden rounded-lg shadow hover:shadow-md"
        >

            <img
                src="{{ asset('storage/'.$ad->ad_image) }}"
                alt="{{ $ad->ad_name }}"
                class="w-full h-auto"
            >

        </a>

    @endif

@else

    <div class="flex {{ $height }} items-center justify-center rounded-lg border-2 border-dashed border-gray-300 bg-gray-100">

        <span class="text-gray-500">

            Advertisement

        </span>

    </div>

@endif