@extends('layouts.frontend')

@section('content')

@include('frontend.partials.seo')

<div class="mx-auto max-w-7xl py-4 sm:py-8">
    <nav class="mb-5 text-sm text-gray-500" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-red-600">Home</a>
        <span class="mx-2">/</span>
        <span>Monthly News</span>
    </nav>

    <header class="relative mb-8 overflow-hidden rounded-2xl bg-gradient-to-br from-red-700 via-red-600 to-orange-500 px-5 py-8 text-white shadow-lg sm:px-9 sm:py-10">
        <div class="absolute -right-8 -top-14 h-48 w-48 rounded-full border-[24px] border-white/10"></div>
        <div class="absolute -bottom-20 right-40 h-44 w-44 rounded-full bg-white/10 blur-2xl"></div>
        <div class="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="mb-2 text-xs font-bold uppercase tracking-[0.22em] text-white/80">Monthly news archive</p>
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-5xl">{{ $monthlyArchiveTitle }}</h1>
                <p class="mt-3 max-w-2xl text-sm text-white/90 sm:text-base">
                    Browse the stories published during {{ $monthlyArchiveTitle }}.
                </p>
                <p class="mt-4 text-sm font-medium text-white/85">
                    {{ number_format($archive->total()) }} {{ Str::plural('story', $archive->total()) }} in this edition
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ route('monthly-news.show', $previousMonthSlug) }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-lg border border-white/40 bg-white/10 px-4 text-sm font-semibold transition hover:bg-white/20"
                   aria-label="View previous month">
                    <span aria-hidden="true">←</span>
                    <span class="ml-2 hidden sm:inline">Previous</span>
                </a>
                <a href="{{ route('monthly-news.show', $nextMonthSlug) }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-lg border border-white/40 bg-white/10 px-4 text-sm font-semibold transition hover:bg-white/20"
                   aria-label="View next month">
                    <span class="hidden sm:inline">Next</span>
                    <span class="ml-2" aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </header>

    <div class="grid grid-cols-12 gap-6 lg:gap-8">
        <section class="col-span-12 lg:col-span-9" aria-labelledby="monthly-stories-heading">
            <div class="mb-4 flex items-center justify-between border-b border-gray-200 pb-3">
                <h2 id="monthly-stories-heading" class="text-xl font-bold text-gray-900">Stories from {{ $monthlyArchiveTitle }}</h2>
                <span class="text-sm text-gray-500">Page {{ $archive->currentPage() }} of {{ max(1, $archive->lastPage()) }}</span>
            </div>

            @if($archive->count())
                @if($archive->currentPage() === 1)
                    @php($featuredNews = $archive->first())
                    <article class="mb-6 grid overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm md:grid-cols-2">
                        <a href="{{ route('news.show', $featuredNews->slug) }}" class="block min-h-56 overflow-hidden bg-gray-100 md:min-h-80">
                            <img src="{{ news_thumbnail($featuredNews->news_thumbnail) }}"
                                 alt="{{ $featuredNews->news_title }}"
                                 loading="eager"
                                 fetchpriority="high"
                                 decoding="async"
                                 class="h-full min-h-56 w-full object-cover transition duration-500 hover:scale-[1.02] md:min-h-80">
                        </a>
                        <div class="flex flex-col justify-center p-5 sm:p-7">
                            <span class="mb-3 w-fit rounded-full bg-red-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-red-700">Featured story</span>
                            <h3 class="text-2xl font-bold leading-tight text-gray-900 sm:text-3xl">
                                <a href="{{ route('news.show', $featuredNews->slug) }}" class="hover:text-red-700">{{ $featuredNews->news_title }}</a>
                            </h3>
                            <p class="mt-3 line-clamp-4 text-sm leading-7 text-gray-600">
                                {{ excerpt($featuredNews->news_description, 32) }}
                            </p>
                            <div class="mt-5 flex flex-wrap items-center gap-3 text-xs text-gray-500">
                                @if($featuredNews->author)
                                    <span>By {{ $featuredNews->author->name }}</span>
                                @endif
                                @if($featuredNews->published_at)
                                    <time datetime="{{ $featuredNews->published_at->toIso8601String() }}">{{ bangla_date($featuredNews->published_at) }}</time>
                                @endif
                            </div>
                        </div>
                    </article>
                @endif

                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach($archive as $item)
                        @if(!($archive->currentPage() === 1 && $loop->first))
                            @include('frontend.components.news-card', [
                                'news' => $item,
                                'showExcerpt' => true,
                                'showDate' => true,
                                'eager' => false,
                                'cardClass' => 'h-full overflow-hidden rounded-xl border border-gray-200 bg-white p-0 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md',
                                'titleClass' => 'px-3 pt-2 text-base font-semibold leading-6',
                            ])
                        @endif
                    @endforeach
                </div>
            @else
                <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center">
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-2xl text-red-600" aria-hidden="true">🗞</div>
                    <h3 class="text-xl font-bold text-gray-900">No stories for {{ $monthlyArchiveTitle }} yet</h3>
                    <p class="mt-2 text-sm text-gray-500">Choose another month to browse the archive.</p>
                    <a href="{{ route('monthly-news.show', $previousMonthSlug) }}" class="mt-5 inline-flex min-h-10 items-center rounded-lg bg-red-600 px-4 font-semibold text-white hover:bg-red-700">Browse previous month</a>
                </div>
            @endif

            <div class="mt-7">
                @include('frontend.components.pagination', ['paginator' => $archive])
            </div>
        </section>

        <aside class="col-span-12 lg:col-span-3">
            <div class="space-y-6 lg:sticky lg:top-24">
                @include('frontend.components.date-archive')
                @include('frontend.sidebar.latest-news')
                @include('frontend.sidebar.most-viewed')
            </div>
        </aside>
    </div>
</div>

@endsection
