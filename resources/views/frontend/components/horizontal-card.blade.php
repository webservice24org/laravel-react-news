@props([
    'news',

    'showCategory' => false,
    'showExcerpt' => false,
    'showDate' => true,
    'showViews' => false,


    'titleClass' => 'text-md',
    'cardClass' => '',
    'imageClass' => 'w-28 h-28',
    'excerptClass' => '',

    'excerptLength' => 12,
    'showReadMore' => false,
])


<a href="{{ route('news.show', $news->slug) }}"
    class="{{ $cardClass }} group flex gap-3 transition hover:bg-gray-50 p-2">

    {{-- Thumbnail --}}

    <div class="shrink-0 overflow-hidden">

        <img src="{{ news_thumbnail($news->news_thumbnail) }}" alt="{{ $news->news_title }}" loading="lazy"
            class="{{ $imageClass }} object-cover">

    </div>

    {{-- Content --}}

    <div class="flex flex-1 flex-col">

        @if($showCategory && $news->categories->isNotEmpty())

            <span class="mb-1 text-xs font-semibold uppercase tracking-wide text-red-600">

                {{ $news->categories->first()->name }}

            </span>

        @endif

        <h3 class="{{ $titleClass }} leading-7 line-clamp-2 group-hover:text-red-600 transition">

            {{ $news->news_title }}

        </h3>

        @if($showExcerpt)

            <p class="mt-2 text-sm text-gray-600 line-clamp-2 {{ $excerptClass }}">

                {{ excerpt($news->news_description, $excerptLength) }}

            </p>

        @endif

        @if($showReadMore)

            <a href="{{ route('news.show', $news->slug) }}"
                class="mt-2 mb-2 ml-2 inline-flex items-center text-sm font-medium text-red-600 hover:text-red-700">
                {{ $readMoreText }} →
            </a>

        @endif



        <div class="mt-2 flex items-center gap-3 text-xs text-gray-500">

            @if($showDate)

                <span>

                    {{ bangla_date($news->published_at) }}

                </span>

            @endif

            @if($showViews)

                <span>

                    👁 {{ bangla_number($news->view_count) }}

                </span>

            @endif

        </div>


    </div>

</a>