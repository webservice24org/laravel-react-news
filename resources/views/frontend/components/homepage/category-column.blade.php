@props([
    'section',
])

@php

$news = collect($section['news'] ?? []);

if($news->isEmpty()){
    return;
}

$featured = $news->first();

$listNews = $news->slice(1,5);

@endphp

<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition hover:shadow-lg">

    {{-- Category Header --}}

    <div class="border-b bg-gray-50 px-4 py-3">

        <div class="flex items-center gap-2">

            <div class="h-5 w-1 rounded-full bg-red-600"></div>

            <a
                href="{{ route('category.show',$section['category']->slug) }}"
                class="text-lg font-bold text-gray-900 transition hover:text-red-600"
            >
                {{ $section['category']->name }}
            </a>

        </div>

    </div>

    <div class="p-4">

        {{-- Featured --}}

        @include('frontend.components.news-card',[
            'news'=>$featured,

            'showExcerpt'=>false,
            'showDate'=>false,

            'imageHeight'=>'aspect-[16/10]',

            'cardClass'=>'shadow-none',

            'contentClass'=>'pt-2',

            'titleClass'=>'text-md mt-2 font-bold leading-snug hover:text-red-600 transition',
        ])

        {{-- List --}}

        @if($listNews->isNotEmpty())

            <div class="mt-4 space-y-3">

                @foreach($listNews as $item)

                    <div class="border-t border-gray-100 pt-2">

                        <a
                            href="{{ route('news.show',$item->slug) }}"
                            class="group flex items-start gap-2"
                        >

                            <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-red-600"></span>

                            <span class="line-clamp-2 text-sm leading-6 text-gray-700 transition group-hover:text-red-600">

                                {{ $item->news_title }}

                            </span>

                        </a>

                    </div>

                @endforeach

            </div>

        @endif

    </div>

</div>