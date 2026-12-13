<div class="shadow-sm bg-white">

    <div class="border-b p-4">

        <h3 class="text-lg font-bold">

            {{ $frontendSettings->most_viewed_title }}

        </h3>

    </div>

    <div class="divide-y">

        @foreach($mostViewedNews as $news)

            @include('frontend.components.horizontal-card', [
                'news' => $news,
                'showViews' => false,
                'showDate' => false,
                'imageClass' => 'w-20 h-14'
            ])

        @endforeach

    </div>

</div>

<div class="bg-white shadow-sm">
    @include('frontend.components.advertisement', [
        'ad' => $ads['global_sidebar_two']
    ])
</div>