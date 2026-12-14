@extends('layouts.frontend')

@section('content')

    @include('frontend.partials.seo')
    @include('frontend.partials.structured-data')

    @php
        $singleNewsLayout = $frontendSettings->single_news_layout ?? 'layout_2';
        $showSingleNewsBreadcrumb = (bool) ($frontendSettings->single_news_show_breadcrumb ?? false);
        $singleNewsBreadcrumbItems = [];
        $singleNewsCategory = $news->categories->first();

        if ($singleNewsCategory) {
            $singleNewsBreadcrumbItems[] = [
                'title' => $singleNewsCategory->name,
                'url' => route('category.show', $singleNewsCategory->slug),
            ];
        }

        $singleNewsBreadcrumbItems[] = [
            'title' => $news->news_title,
            'url' => route('news.show', $news->slug),
        ];
    @endphp

    <div class="mx-auto max-w-7xl px-4 py-8">
        @if($showSingleNewsBreadcrumb)
            @include('frontend.partials.breadcrumb', ['items' => $singleNewsBreadcrumbItems])
        @endif

        <div class="grid grid-cols-12 gap-6">
            @if($singleNewsLayout === 'layout_1')
                <aside class="col-span-12 lg:col-span-2">
                    @include('frontend.news.meta-sidebar')
                </aside>
            @endif

            <main class="col-span-12 {{ $singleNewsLayout === 'layout_1' ? 'lg:col-span-7' : 'lg:col-span-9' }}">
                @include('frontend.news.article')
            </main>

            <aside class="col-span-12 lg:col-span-3">
                <div class="sticky top-24 space-y-6">
                    @include('frontend.components.monthly-edition-calendar')
                    @include('frontend.components.date-archive')
                    @include('frontend.sidebar.latest-news')
                    @include('frontend.sidebar.most-viewed')
                </div>
            </aside>
        </div>
    </div>

@endsection
