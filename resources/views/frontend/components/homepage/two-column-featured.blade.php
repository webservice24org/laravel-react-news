@php

$news = collect($section['news'] ?? []);

if($news->isEmpty()){
    return;
}

$featured = $news->first();

$listNews = $news->slice(1);

@endphp

<section class="mx-auto max-w-7xl py-8">

    @include('frontend.components.section-title',[
        'title'=>$section['category']?->name ?? $section['title'],
        'url'=>$section['category']
            ? route('category.show',$section['category']->slug)
            : null,
        'linkTitle'=>true,
        'urlText'=>'আরও দেখুন'
    ])

    <div class="grid gap-8 md:grid-cols-12">

        {{-- Featured Story --}}

        <div class="md:col-span-6">

            @include('frontend.components.news-card',[
                'news'=>$featured,

                'showCategory'=>false,
                'showDate'=>false,
                'showExcerpt'=>true,

                'cardClass'=>'overflow-hidden rounded-xl border border-gray-200 shadow-sm',

                'imageHeight'=>'h-80',

                'contentClass'=>'p-5',

                'titleClass'=>'text-3xl mt-2 p-2 font-bold leading-tight hover:text-red-600 transition',

                'excerptClass'=>'mt-3 text-gray-600 leading-7 line-clamp-4',

                'excerptLength'=>35,
                'showReadMore'=>true,
            ])

        </div>

        {{-- Right Side List --}}

        <div class="space-y-4 md:col-span-6">

            @foreach($listNews as $item)

                @include('frontend.components.horizontal-card',[
                    'news'=>$item,

                    'showDate'=>false,
                    'showExcerpt'=>true,

                    'cardClass'=>'rounded-xl border border-gray-200 p-2 shadow-sm hover:shadow-md transition',

                    'imageClass'=>'w-24 h-24 rounded-lg object-cover',

                    'titleClass'=>'font-bold leading-snug hover:text-red-600 transition',

                    'excerptClass'=>'mt-2 text-sm text-gray-600 line-clamp-2',

                    'excerptLength'=>20,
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