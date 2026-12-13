@props(['news'])

<div class="flex gap-3 py-3 border-b">

    <div class="w-7 text-red-600 font-bold">

        {{ $loop->iteration }}

    </div>

    <div>

        <a
            href="{{ route('news.show',$news->slug) }}"
            class="font-medium hover:text-red-600"
        >
            {{ $news->news_title }}
        </a>

    </div>

</div>