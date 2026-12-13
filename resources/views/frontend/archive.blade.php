@extends('layouts.frontend')

@section('content')

@include('frontend.partials.seo')

<div class="mx-auto max-w-7xl px-4 py-8">

    

    @if(isset($author))

        @include('frontend.components.author-card',[
            'author'=>$author,
            'cardClass'=> 'bg-white p-4 shadow-sm mb-5',
            'showBio'=>true,
        ])

    @else

        
        @if(!empty($breadcrumb))
            @include('frontend.partials.breadcrumb', [
                'items' => $breadcrumb
            ])
        @endif

        @include('frontend.partials.page-header',[
            'title'=>$pageTitle ?? '',
            'description'=>$pageDescription ?? null
        ])


    @endif

    <div class="grid grid-cols-12 gap-8">

        <div class="col-span-12 lg:col-span-9">

            <div class="grid gap-4 md:grid-cols-3">
                @forelse($archive as $item)

                    @include('frontend.components.news-card',[
                        'news'=>$item,
                        'showExcerpt'=>false,
                        'showDate'=>false,
                        'eager'=>$loop->first,
                        'cardClass'=>'shadow-sm',
                        'titleClass'=>'hover:text-red-600 transition p-3'
                    ])

                @empty

                    <div class="rounded-lg border p-8 text-center text-gray-500">

                        @include('frontend.components.empty-state',[
                            'title'=>'No Search Results',
                            'message'=>'Try another keyword.'
                        ])

                    </div>

                @endforelse
            </div>


            <div class="mt-8">

                @include('frontend.components.pagination',[
                    'paginator'=>$archive
                ])

            </div>

            @if(!empty($belowGridAd))

                <div class="my-8">

                    @include('frontend.components.advertisement', [
                        'ad' => $belowGridAd,
                    ])

                </div>

            @endif

        </div>

        <aside class="col-span-12 lg:col-span-3">

            <div class="sticky top-24 space-y-8">

                @include('frontend.components.date-archive')

                @include('frontend.sidebar.latest-news')

                @include('frontend.sidebar.most-viewed')

            </div>

        </aside>

    </div>

</div>

@endsection