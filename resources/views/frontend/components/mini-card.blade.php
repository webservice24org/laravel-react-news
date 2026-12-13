@props([
    'news',
])

<a
    href="{{ route('news.show',$news->slug) }}"
    class="group flex gap-3"
>

    <img
        src="{{ news_thumbnail($news) }}"
        class="h-16 w-20 rounded object-cover"
        alt="{{ $news->news_title }}"
    >

    <div>

        <h4 class="line-clamp-2 text-sm font-semibold group-hover:text-red-600">

            {{ $news->news_title }}

        </h4>

        <div class="mt-1 text-xs text-gray-500">

            {{ bangla_date($news->published_at) }}

        </div>

    </div>

</a>