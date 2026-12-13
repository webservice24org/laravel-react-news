@php

$videos = $section->videos ?? collect();

if ($videos->count() < 5) {
    return;
}

$featured = $videos[0];

$sideVideos = $videos->slice(1, 4);

@endphp

<section class="mx-auto mt-8 max-w-7xl py-5">

    @include('frontend.components.section-title',[
        'title'=>'ভিডিও',
        'url'=>route('videos.index'),
        'linkTitle'=>true,
        'urlText'=>'আরও দেখুন'
    ])

    <div class="grid gap-8 lg:grid-cols-12">

        {{-- Featured Video --}}
        <div class="lg:col-span-8">

            @include('frontend.components.video.video-card', [
                'video' => $featured,
                'showDescription' => true,
                'imageHeight' => 'h-[450px]',
                'titleClass' => 'mt-4 text-3xl font-bold leading-tight hover:text-red-600 transition',
                'showDate'=>false,
            ])

        </div>

        {{-- Side Videos --}}
        <div class="space-y-5 lg:col-span-4">

            @foreach($sideVideos as $video)

                @include('frontend.components.video.video-card', [
                    'video' => $video,
                    'showDate' => false,
                    'imageWidth' => 'w-30 flex-shrink-0',
                    'imageHeight' => 'h-25',
                    'cardClass' => 'flex gap-3 shadow-sm',
                    'titleClass' => 'mt-0 text-base font-semibold leading-snug p-2',
                    'showPlayBtn'=>false,
                    'roundClass' => '',
                ])

            @endforeach

        </div>

    </div>

</section>