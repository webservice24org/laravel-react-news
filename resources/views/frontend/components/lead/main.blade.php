@if($news)

<div class="grid md:grid-cols-2 gap-6 items-center border-b pb-6">

    <div>

        <a href="{{ route('news.show',$news->slug) }}">

            <h1 class="text-3xl font-bold leading-snug mb-4 hover:text-red-600 transition">

                {{ $news->news_title }}

            </h1>

        </a>

        <p class="text-gray-700 leading-relaxed">

            {{ excerpt($news->news_description,20) }}

        </p>

    </div>

    <div>

        <a href="{{ route('news.show',$news->slug) }}">

            <img
                src="{{ news_thumbnail($news->news_thumbnail) }}"
                alt="{{ $news->news_title }}"
                loading="eager"
                fetchpriority="high"
                decoding="async"
                class="w-full h-64 object-cover rounded-lg"
            >

        </a>

    </div>

</div>

@endif