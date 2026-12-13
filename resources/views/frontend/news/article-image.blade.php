@if($news->news_thumbnail)

<figure class="mt-8">

    <img
        src="{{ news_thumbnail($news->news_thumbnail) }}"
        alt="{{ $news->news_title }}"
        loading="eager"
        fetchpriority="high"
        decoding="async"
        class="w-full max-h-125 object-contain rounded-lg bg-gray-100"
    >

    @if($news->thumbnail_caption)

    <figcaption class="mt-2 text-xs text-gray-500">

        {{ $news->thumbnail_caption }}

    </figcaption>

    @endif

</figure>

@endif