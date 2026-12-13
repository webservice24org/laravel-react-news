@php

$videos = $section->videos ?? collect();

if($videos->isEmpty()){
    return;
}

@endphp

<section class="mx-auto mt-8 max-w-7xl py-8">

    @include('frontend.components.section-title',[
        'title' => 'ভিডিও',
        'url' => route('videos.index'),
        'linkTitle' => true,
        'urlText' => 'আরও দেখুন'
    ])

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">

        @foreach($videos as $video)

            @include('frontend.components.video.video-card',[
                'video'=>$video,
                'cardClass'=>'shadow-sm',
                'roundClass' => '',
                'titleClass' => 'p-2 mt-3 text-md font-semibold leading-7',
                'showDate' => false,
            ])

        @endforeach

    </div>

</section>