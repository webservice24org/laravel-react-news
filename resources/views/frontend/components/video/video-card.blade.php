@props([
    'video',

    'cardClass' => '',

    'titleClass' => 'mt-3 text-md font-semibold leading-snug',

    'showDescription' => false,

    'showDate' => true,

    'imageHeight' => 'h-56',
    'imageWidth' => 'w-full',
    'roundClass' => 'rounded-xl',
    'showPlayBtn' =>true,
])

<div
   
    class="group block {{ $cardClass }}"
>

    <div class="relative overflow-hidden {{ $roundClass }}">

        <img
            src="{{ $video->thumbnail
                ? asset('storage/'.$video->thumbnail)
                : asset('images/video-placeholder.jpg') }}"
            alt="{{ $video->title }}"
            class="{{ $imageWidth }} {{ $imageHeight }} object-cover transition duration-300 group-hover:scale-105"
            loading="lazy"
        />

        {{-- Play Button --}}
        @if ($showPlayBtn)
            @php
            $url = $video->video_type === 'upload'
                ? asset('storage/'.$video->video_url)
                : trim($video->video_url);
            @endphp

            <button
                type="button"
                data-video-play
                data-type="{{ $video->video_type }}"
                data-url="{{ $url }}"
                class="absolute inset-0 flex items-center justify-center"
                aria-label="Play Video"
            >

            

                <div
                    class="flex h-16 w-16 items-center justify-center rounded-full bg-red-600/90 shadow-lg transition group-hover:scale-110"
                >

                    <svg
                        class="ml-1 h-7 w-7 text-white"
                        fill="currentColor"
                        viewBox="0 0 20 20"
                    >
                        <path d="M6 4l10 6-10 6V4z"/>
                    </svg>

                </div>

            </button>

        @endif

    </div>
    <a href="{{ route('videos.show', $video->slug) }}">
        <h3 class="{{ $titleClass }} transition group-hover:text-red-600">

            {{ $video->title }}

        </h3>
    </a>

    @if($showDate)

        @include('frontend.components.video.video-meta')

    @endif

    @if($showDescription)

        <p class="mt-2 line-clamp-3 text-sm text-gray-600">

            {{ Str::limit(strip_tags($video->description),120) }}

        </p>

    @endif

</div>