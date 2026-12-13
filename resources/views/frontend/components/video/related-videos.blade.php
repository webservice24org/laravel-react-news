<section class="mt-12 shadow p-3">

    <h2 class="mb-6 text-xl font-bold">

        Related Videos

    </h2>

    <div class="grid gap-4 md:grid-cols-3">

    @foreach($relatedVideos as $item)

            @continue($item->id === $video->id)

            @include(
                'frontend.components.video.video-card',
                [
                    'video' => $item,
                    'showDate'=>false,
                    'roundClass' => '',
                    'titleClass'=>'p-2 text-md',
                    'imageHeight' => 'h-full',
                    'imageWidth' => 'w-full',
                ]
            )

        @endforeach

    </div>

</section>