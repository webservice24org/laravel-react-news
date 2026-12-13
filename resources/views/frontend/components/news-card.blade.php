@props([
    'news',

    'showCategory' => false,
    'showExcerpt' => true,
    'eager' => false,
    'showDate' => true,
    'contentClass' => 'p-4',

    'cardClass' => 'shadow-sm rounded-lg bg-white',
    'titleClass' => 'mt-2 text-md leading-7',
    'imageHeight' => 'h-52',

    'excerptLength' => 20,

    'showReadMore' => false,
    'readMoreText' => 'বিস্তারিত',
])



@php
    $category = $showCategory ? $news->categories->first() : null;
@endphp

<article class="group {{ $cardClass }}">

    <a href="{{ route('news.show', $news->slug) }}">

        <div class="overflow-hidden bg-gray-100">

            <img
                src="{{ news_thumbnail($news->news_thumbnail) }}"
                alt="{{ $news->news_title }}"
                loading="{{ $eager ? 'eager' : 'lazy' }}"
                decoding="async"
                @if($eager) fetchpriority="high" @endif
                class="aspect-16/10 w-full object-cover"
            >

        </div>

    </a>

    @if($showCategory && $category)

        <div class="mt-3">

            <a
                href="{{ route('category.show',$category->slug) }}"
                class="text-xs font-semibold uppercase tracking-wide text-red-600 hover:underline"
            >
                {{ $category->name }}
            </a>

        </div>

    @endif

    <h3 class="{{ $titleClass }}">

        <a
            href="{{ route('news.show',$news->slug) }}"
            class="hover:text-red-600 transition"
        >
            {{ $news->news_title }}
        </a>

    </h3>

    @if($showExcerpt)

        <p class="mt-2 p-2 text-sm leading-6 text-gray-600">

            {{ excerpt($news->news_description, $excerptLength) }}

        </p>

    @endif

    @if($showReadMore)

        <a
            href="{{ route('news.show',$news->slug) }}"
            class="mt-2 mb-2 ml-2 inline-flex items-center text-sm font-medium text-red-600 hover:text-red-700"
        >
            {{ $readMoreText }} →
        </a>

    @endif

    @if($showDate)

        <div class="mt-3 text-xs text-gray-500">

            {{ bangla_date($news->published_at) }}

        </div>

    @endif

</article>