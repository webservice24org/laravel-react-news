@extends('layouts.frontend')

@section('content')

<div class="max-w-7xl mx-auto py-8">

    @include('frontend.partials.page-header',[
        'title' => $category->name,
    ])

    @include('frontend.components.video.video-category-menu')

    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5 mt-6">

        @foreach($videos as $video)

            @include('frontend.components.video.video-card',[
                'video'=>$video,
                'showDate'=>false,
                'cardClass'=>'shadow-sm',
                'roundClass'=>'',
                'titleClass'=>'p-2',
            ])

        @endforeach

    </div>

    <div class="mt-10">

        {{ $videos->links() }}

    </div>

</div>

@endsection