@props([
    'news',
    'height' => 'h-96',
    'showCategory' => true,
])

<a
    href="{{ route('news.show',$news->slug) }}"
    class="group relative block overflow-hidden rounded-xl"
>

    <img
        src="{{ news_thumbnail($news) }}"
        alt="{{ $news->news_title }}"
        loading="lazy"
        class="w-full {{ $height }} object-cover transition duration-500 group-hover:scale-105"
    >

    <div class="absolute inset-0 bg-linear-to-t from-black/90 via-black/30 to-transparent"></div>

    <div class="absolute bottom-0 left-0 right-0 p-6">

        @if($showCategory && $news->categories->isNotEmpty())

            <span class="inline-block rounded bg-red-600 px-3 py-1 text-xs font-semibold text-white">

                {{ $news->categories->first()->name }}

            </span>

        @endif

        <h2 class="mt-3 text-2xl font-bold leading-tight text-white group-hover:text-red-300">

            {{ $news->news_title }}

        </h2>

    </div>

</a>