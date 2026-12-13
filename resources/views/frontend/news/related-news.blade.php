@if($relatedNews->count())

<section class="mt-12 shadow p-3">

    <h2 class="mb-6 text-xl font-bold">

        {{ $frontendSettings->related_news_title }}

    </h2>

    <div class="grid gap-4 md:grid-cols-3">

        @foreach($relatedNews as $item)

            @include('frontend.components.news-card',[
                'news'=>$item,
                'showExcerpt' => false,
                'showDate' => false,
                'cardClass'=>'mt-2 text-md leading-7'
            ])

        @endforeach

    </div>

</section>

@endif