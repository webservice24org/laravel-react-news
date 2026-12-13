@php

$news = $section['news'] ?? collect();

if ($news->count() < 9) {
    return;
}

$featured = $news[0];

$leftItems = $news->slice(1,2);

$rightItems = $news->slice(3,2);

$bottomItems = $news->slice(5,4);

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

    <div class="grid gap-6 md:grid-cols-12">

        {{-- LEFT --}}

        <div class="space-y-6 md:col-span-3">

            @foreach($leftItems as $item)

                @include('frontend.components.news-card',[
                    'news'=>$item,
                    'showExcerpt'=>false,
                    'showDate'=>false,

                    'imageHeight'=>'h-36',

                    'cardClass'=>'shadow-none',

                    'contentClass'=>'pt-2',

                    'titleClass'=>'text-md mt-2 font-semibold hover:text-red-600 transition',
                ])

            @endforeach

        </div>

        {{-- FEATURED --}}

        <div class="space-y-4 md:col-span-6">

            @include('frontend.components.news-card',[
                'news'=>$featured,

                'showExcerpt'=>false,
                'showDate'=>false,

                'excerptLength'=>25,

                'imageHeight'=>'h-64',

                'cardClass'=>'shadow-none',

                'contentClass'=>'pt-2',

                'titleClass'=>'text-3xl mt-3 font-bold leading-tight hover:text-red-600 transition',
            ])

        </div>

        {{-- RIGHT --}}

        <div class="space-y-6 md:col-span-3">

            @foreach($rightItems as $item)

                @include('frontend.components.news-card',[
                    'news'=>$item,

                    'showExcerpt'=>false,
                    'showDate'=>false,

                    'imageHeight'=>'h-36',

                    'cardClass'=>'shadow-none',

                    'contentClass'=>'pt-2',

                    'titleClass'=>'text-md mt-2 font-semibold hover:text-red-600 transition',
                ])

            @endforeach

        </div>

    </div>

    {{-- Bottom Four --}}

    @if($bottomItems->isNotEmpty())

        <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">

            @foreach($bottomItems as $item)

                @include('frontend.components.news-card',[
                    'news'=>$item,

                    'showExcerpt'=>false,
                    'showDate'=>false,

                    'imageHeight'=>'h-32',

                    'cardClass'=>'shadow-none',

                    'contentClass'=>'pt-2',

                    'titleClass'=>'text-md mt-2 font-semibold hover:text-red-600 transition',
                ])

            @endforeach

        </div>

    @endif

</section>

@if(($homepageSettings['show_advertisements'] ?? true) && $section->advertisement)

        <div class="max-w-7xl mx-auto py-6">

            @include('frontend.components.advertisement',[
                'ad'=>$section->advertisement
            ])

        </div>

    @endif