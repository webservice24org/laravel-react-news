@php

$news = collect($section['news'] ?? []);

if($news->isEmpty()){
    return;
}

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

    <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">

        @foreach($news as $item)

            <div class="relative">

                @include('frontend.components.news-card',[
                    'news'=>$item,

                    'showCategory'=>false,
                    'showDate'=>false,
                    'showExcerpt'=>false,

                    'cardClass'=>'shadow-sm',

                    'imageHeight'=>'aspect-[4/3]',

                    'contentClass'=>'pt-4',

                    'titleClass'=>'text-md p-2 mt-1 font-bold leading-snug line-clamp-3 hover:text-red-600 transition',
                ])

                {{-- Vertical Divider --}}

            </div>

        @endforeach

    </div>

</section>

@if(($homepageSettings['show_advertisements'] ?? true) && $section->advertisement)

        <div class="max-w-7xl mx-auto py-6">

            @include('frontend.components.advertisement',[
                'ad'=>$section->advertisement
            ])

        </div>

    @endif