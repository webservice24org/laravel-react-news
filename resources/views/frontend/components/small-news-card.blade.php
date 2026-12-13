@props(['news'])

@php

$image = $news->news_thumbnail
    ? asset('storage/'.$news->news_thumbnail)
    : asset('images/news-placeholder.jpg');

@endphp

<article class="flex gap-3">

    <a
        href="{{ route('news.show',$news->slug) }}"
        class="shrink-0"
    >

        <img
            src="{{ $image }}"
            alt="{{ $news->news_title }}"
            loading="lazy"
            class="h-20 w-28 rounded object-cover"
        >

    </a>

    <div>

        <a
            href="{{ route('news.show',$news->slug) }}"
            class="font-semibold leading-6 hover:text-red-600"
        >

            {{ $news->news_title }}

        </a>

        <div class="mt-2 text-xs text-gray-500">

            {{ $news->published_at?->format('d M Y') }}

        </div>

    </div>
