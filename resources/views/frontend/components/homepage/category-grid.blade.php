@php

$news = $section['news'] ?? collect();

if ($news->isEmpty()) {
    return;
}

@endphp

<section class="mx-auto mt-8 max-w-7xl py-2">

    @include('frontend.components.section-title',[
        'title'=>$section['category']?->name ?? $section['title'],
        'url'=>$section['category']
            ? route('category.show',$section['category']->slug)
            : null,
        'linkTitle'=>true,
        'urlText'=>'আরও দেখুন'
    ])

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">

        @foreach($news as $item)

            @include('frontend.components.news-card',[
                'news'=>$item,
                'showCategory'=>false,
                'showExcerpt'=>false,
                'showDate'=>false,

                'cardClass'=>'overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm hover:shadow-md transition',

                'titleClass'=>'px-4 pb-2 text-md pt-2 font-semibold leading-snug hover:text-red-600 transition',

                'imageHeight'=>'h-48',
            ])

        @endforeach

    </div>

</section>

@if(($homepageSettings['show_advertisements'] ?? true) && $section->advertisement)

    <div class="max-w-7xl mx-auto py-6">

        @include('frontend.components.advertisement', [
            'ad' => $section->advertisement,
        ])

    </div>

@endif