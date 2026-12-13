@php
    $videos = $section->videos ?? collect();
    if($videos->isEmpty()){
        return;
    }
@endphp

<section class="mx-auto max-w-7xl py-10">

    @include('frontend.components.section-title',[
        'title'=>'ভিডিও',
        'url'=>route('videos.index'),
        'linkTitle'=>true,
        'urlText'=>'আরও দেখুন'
    ])

    <!-- Make this container relative and assign both classes here -->
    <div class="swiper homepage-video-slider relative">

        <div class="swiper-wrapper">
            @foreach($videos as $video)
                <div class="swiper-slide">
                    @include(
                        'frontend.components.video.video-card',
                        [
                            'video'=>$video,
                            'cardClass'=>'shadow-sm',
                            'roundClass' => '',
                            'titleClass' => 'p-2 mt-3 text-md font-semibold leading-7',
                            'showDate' => false,
                        ]
                    )
                </div>
            @endforeach
        </div>

        <!-- Custom Navigation Arrows -->
    <button type="button" class="js-prev-btn absolute left-0 top-1/2 -translate-y-1/2 z-10 -ml-4 flex h-10 w-10 items-center justify-center rounded-full bg-slate-900/80 text-white shadow-lg transition hover:bg-slate-900 hover:scale-110 focus:outline-none">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
    </button>

    <button type="button" class="js-next-btn absolute right-0 top-1/2 -translate-y-1/2 z-10 -mr-4 flex h-10 w-10 items-center justify-center rounded-full bg-slate-900/80 text-white shadow-lg transition hover:bg-slate-900 hover:scale-110 focus:outline-none">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
    </button>

    <!-- Custom Pagination Dots Container -->
    <div class="js-pagination flex justify-center gap-2 mt-6"></div>

    </div>

</section>