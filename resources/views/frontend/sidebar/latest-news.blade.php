<div class="bg-white shadow-sm">

    <div class="border-b p-4">

        <h3 class="text-lg font-bold">
            {{ $frontendSettings->latest_news_title }}
            

        </h3>

    </div>

    <div class="divide-y">

       @foreach($latestNews as $news)

            @include('frontend.components.horizontal-card',[
                'news'=>$news,
                'showDate'=>true,
                'imageClass'=>'w-20 h-14'
            ])

        @endforeach

    </div>

</div>

<div class="bg-white shadow-sm">
    @include('frontend.components.advertisement', [
        'ad' => $ads['global_sidebar_one']
    ])
</div>