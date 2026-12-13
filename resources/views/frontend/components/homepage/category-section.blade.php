@php

$news = $section['news'] ?? collect();

if ($news->count() < 2) {
    return;
}

$featured = $news->first();

$others = $news->slice(1, 4);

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

    <div class="grid gap-6 md:grid-cols-12">

        {{-- Featured Story --}}
        <div class="md:col-span-6">

            @include('frontend.components.news-card',[
                'news'=>$featured,

                'showExcerpt'=>true,
                'showDate'=>false,

                'excerptLength'=>35,

                'imageHeight'=>'h-96',

                'cardClass'=>'overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm hover:shadow-md transition',

                'contentClass'=>'p-6',

                'titleClass'=>'text-3xl md:text-3xl p-2 mt-3 font-bold leading-tight hover:text-red-600 transition',
                'showReadMore'=>true,
            ])

        </div>

        {{-- Right Stories --}}
        <div class="grid grid-cols-2 gap-3 md:col-span-6">

            @foreach($others as $item)

                @include('frontend.components.news-card',[
                    'news'=>$item,

                    'showExcerpt'=>false,
                    'showDate'=>false,

                    'excerptLength'=>12,

                    'imageHeight'=>'h-36',

                    'cardClass'=>'overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm hover:shadow-md transition',

                    'contentClass'=>'p-4',

                    'titleClass'=>'text-md mt-1 p-2 font-semibold leading-snug hover:text-red-600 transition',
                    'showReadMore'=>true,
                ])

            @endforeach

        </div>

    </div>

</section>

@if(($homepageSettings['show_advertisements'] ?? true) && $section->advertisement)

    <div class="max-w-7xl mx-auto py-6">

        @include('frontend.components.advertisement',[
            'ad'=>$section->advertisement
        ])

    </div>

@endif