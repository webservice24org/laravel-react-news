@php

$news = $section['news'] ?? collect();

if ($news->count() < 5) {
    return;
}

$featured = $news[0];

$leftItems = $news->slice(1,2);

$rightItems = $news->slice(3,2);

@endphp

<section class="mx-auto mt-8 max-w-7xl py-8">

    @include('frontend.components.section-title',[
        'title'=>$section['category']?->name ?? $section['title'],
        'url'=>$section['category']
            ? route('category.show',$section['category']->slug)
            : null,
        'linkTitle'=>true,
        'urlText'=>'আরও দেখুন'
    ])

    <div class="grid gap-8 md:grid-cols-12">

        {{-- LEFT --}}

        <div class="space-y-5 md:col-span-3">

            @foreach($leftItems as $item)

                @include('frontend.components.news-card',[
                    'news'=>$item,
                    'showExcerpt'=>false,
                    'showDate'=>false,
                    'cardClass'=>'border-b pb-5 shadow-none rounded-none',
                    'titleClass'=>'mt-2 text-md font-semibold hover:text-red-600 transition',
                ])

            @endforeach

        </div>

        {{-- FEATURED --}}

        <div class="md:col-span-6">

            @include('frontend.components.news-card',[
                'news'=>$featured,
                'showExcerpt'=>false,
                'showDate'=>false,
                'cardClass'=>'shadow-none',
                'titleClass'=>'mt-3 text-3xl font-bold leading-tight hover:text-red-600 transition',
                'imageHeight'=>'h-96',
            ])

        </div>

        {{-- RIGHT --}}

        <div class="space-y-5 md:col-span-3">

            @foreach($rightItems as $item)

                @include('frontend.components.news-card',[
                    'news'=>$item,
                    'showExcerpt'=>false,
                    'showDate'=>false,
                    'cardClass'=>'border-b pb-5 shadow-none rounded-none',
                    'titleClass'=>'mt-2 text-md font-semibold hover:text-red-600 transition',
                ])

            @endforeach

        </div>

    </div>

</section>

@if(($homepageSettings['show_advertisements'] ?? true) && $section->advertisement)

    <div class="max-w-7xl mx-auto py-6">

        @include('frontend.components.advertisement', [
            'ad' => $section->advertisement,
        ])

    </div>

@endif