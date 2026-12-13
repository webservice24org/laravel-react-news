@extends('layouts.frontend')

@section('content')

    {{-- Latest news ticker --}}
    @if($homepageSettings['show_ticker'] ?? true)
        @include('frontend.components.homepage.latest-news-ticker', [
            'newsItems' => $latestTickerNews,
        ])
    @endif

    {{-- Shared advertisement below every header design --}}
    @if(($homepageSettings['show_advertisements'] ?? true))
    <div class="mx-auto max-w-7xl mt-2 px-4">
        @include('frontend.components.advertisement', [
            'ad' => $ads['global_header_bottom'] ?? null
        ])
    </div>
    @endif

    @if($homepageSettings['show_lead'] ?? true)
        @include('frontend.components.lead.section', [
            'leadNews' => $leadNews,
            'subLeadNews' => $subLeadNews,
        ])
    @endif

    {{-- Homepage Sections --}}
    @foreach($sections as $section)

        @php
            $section = (object) $section;
        @endphp

        {{-- Four Category Block is rendered later --}}
        @continue($section->type === 'four-category-block')
        @continue($section->type === 'advertisement' && !($homepageSettings['show_advertisements'] ?? true))

        {{-- Skip empty sections --}}
        @continue(!\App\Helpers\HomepageBuilder::hasContent($section))

        @include(
            \App\Helpers\HomepageBuilder::component($section->type),
            [
                'section' => $section,
                'title' => \App\Helpers\HomepageBuilder::title($section),
            ]
        )

    @endforeach


    {{-- Four Category Block --}}
    @foreach(
            \App\Helpers\HomepageBuilder::groupFourCategoryBlocks(
                collect($sections)->map(fn($section) => (object) $section)
            ) as $group
        )

        @include(
            'frontend.components.homepage.four-category-block',
            [
                'categories' => $group,
            ]
        )

    @endforeach

@endsection