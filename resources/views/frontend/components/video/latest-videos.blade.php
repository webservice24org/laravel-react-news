@if($latestVideos->isNotEmpty())

<div class=" bg-white shadow-sm">

    <div class="border-b px-4 py-3">

        <h3 class="text-lg font-bold">
            সর্বশেষ ভিডিও
        </h3>

    </div>

    <div class="divide-y">

        @foreach($latestVideos as $video)

            <a
                href="{{ route('videos.show', $video->slug) }}"
                class="group flex gap-3 p-3 hover:bg-gray-50"
            >

                {{-- Thumbnail --}}
                <div class="relative w-28 shrink-0 overflow-hidden rounded-md">

                    <img
                        src="{{ $video->thumbnail
                            ? asset('storage/'.$video->thumbnail)
                            : asset('images/video-placeholder.jpg') }}"
                        alt="{{ $video->title }}"
                        class="h-20 w-full object-cover transition duration-300 group-hover:scale-105"
                        loading="lazy"
                    >

                    {{-- Play Icon --}}
                    <div
                        class="absolute inset-0 flex items-center justify-center"
                    >

                        <div
                            class="flex h-8 w-8 items-center justify-center rounded-full bg-red-600/90"
                        >

                            <svg
                                class="ml-0.5 h-4 w-4 text-white"
                                fill="currentColor"
                                viewBox="0 0 20 20"
                            >
                                <path d="M6 4l10 6-10 6V4z"/>
                            </svg>

                        </div>

                    </div>

                </div>

                {{-- Content --}}
                <div class="flex-1">

                    <h4
                        class="line-clamp-2 text-sm font-semibold leading-6 group-hover:text-primary"
                    >
                        {{ $video->title }}
                    </h4>

                    <div class="mt-2 text-xs text-gray-500">

                        {{ $video->published_at?->diffForHumans() }}

                    </div>

                </div>

            </a>

        @endforeach

    </div>

</div>

@endif