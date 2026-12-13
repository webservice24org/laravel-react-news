@php
    $publisherName = config('app.name');
@endphp

<div class="my-6 rounded-xl border border-gray-200 bg-gray-50 px-4 py-4 sm:px-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        {{-- Author and publisher information --}}
        <div class="flex min-w-0 items-center gap-3">
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-full border border-gray-200 bg-white text-lg font-bold text-gray-700">
                @if($news->author?->profile?->profile_photo)
                    <img src="{{ profile_photo($news->author->profile->profile_photo) }}" alt="{{ $news->author->name }}"
                        class="h-full w-full object-cover">
                @else
                    {{ mb_substr($publisherName, 0, 1) }}
                @endif
            </div>

            <div class="min-w-0">
                @if($news->author)
                    <a href="{{ route('author.show', $news->author->id) }}"
                        class="block truncate text-base font-semibold text-gray-900 hover:text-blue-700">
                        {{ $news->author->name }}
                    </a>
                @else
                    <span class="block text-base font-semibold text-gray-900">
                        {{ $publisherName }}
                    </span>
                @endif

                <div class="mt-0.5 text-sm text-gray-500">
                    <span class="hidden">{{ $publisherName }}</span>

                    @if($news->published_at)
                        <span class="mx-1.5" aria-hidden="true">·</span>
                        <time datetime="{{ $news->published_at->toIso8601String() }}">
                            প্রকাশিত: {{ bangla_date($news->published_at) }}
                        </time>
                    @endif
                </div>
            </div>
        </div>

        {{-- Share controls --}}
        <div class="shrink-0 sm:ml-auto">
            @include('frontend.partials.share-buttons')
        </div>

    </div>
</div>