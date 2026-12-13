@extends('layouts.frontend')

@section('content')
    @if($homepageSettings['show_ticker'])
        @include('frontend.components.homepage.latest-news-ticker', ['newsItems' => $latestTickerNews])
    @endif

    @if($homepageSettings['show_advertisements'])
        @include('frontend.components.advertisement', ['ad' => $ads['global_header_bottom'] ?? null])
    @endif

    <section class="space-y-6" aria-label="ম্যাগাজিন সংস্করণ" data-magazine-source="{{ $magazineSource }}">
        @component('frontend.components.magazine.layout')
            @if($homepageSettings['show_advertisements'] && isset($magazineTopBanners['magazine_top_one']))
                @slot('topOne')
                    @include('frontend.components.magazine.top-banner', ['banner' => $magazineTopBanners['magazine_top_one'], 'eager' => true])
                @endslot
            @endif
            @if($homepageSettings['show_advertisements'] && isset($magazineTopBanners['magazine_top_two']))
                @slot('topTwo')
                    @include('frontend.components.magazine.top-banner', ['banner' => $magazineTopBanners['magazine_top_two'], 'eager' => true])
                @endslot
            @endif
            @if(!empty($magazineNavigation))
                @slot('navigation')
                    @include('partials.magazine.navigation', ['items' => $magazineNavigation])
                @endslot
            @endif
            @if(!empty($magazineEditionLinks))
                @slot('editionSelector')
                    @include('partials.magazine.edition-selector', ['links' => $magazineEditionLinks, 'selectedKey' => $magazine['edition']['edition_key']])
                @endslot
            @endif
            @if($homepageSettings['show_advertisements'] && isset($magazineCenterBanner))
                @slot('centerAd')
                    <div class="min-w-0 overflow-hidden rounded-lg border border-neutral-200 bg-white" data-magazine-center-placement="magazine_center">
                        <p class="px-2 py-1 text-center text-xs text-neutral-600">বিজ্ঞাপন</p>
                        @include('frontend.components.magazine.top-banner', ['banner' => $magazineCenterBanner])
                    </div>
                @endslot
            @endif
            @if($homepageSettings['show_advertisements'] && !empty($magazineRightBanners))
                @slot('rightAds')
                    @foreach($magazineRightBanners as $placement => $banner)
                        <div class="min-w-0 overflow-hidden rounded-lg border border-neutral-200 bg-white" data-magazine-right-placement="{{ $placement }}">
                            <p class="px-2 py-1 text-center text-xs text-neutral-600">বিজ্ঞাপন</p>
                            @include('frontend.components.magazine.top-banner', ['banner' => $banner])
                        </div>
                    @endforeach
                @endslot
            @endif
            <header class="overflow-hidden rounded-lg border border-neutral-200 bg-white" data-magazine-edition-header>
                <div class="h-1 bg-red-700" aria-hidden="true"></div>
                <div class="grid items-center gap-5 p-4 sm:p-6 {{ $magazine['cover_url'] !== null ? 'lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]' : '' }}">
                    @if($magazine['cover_url'] !== null)
                        <figure class="mx-auto w-full max-w-48" data-magazine-cover>
                            <img class="aspect-[3/4] w-full rounded border border-neutral-200 object-contain" src="{{ asset(ltrim($magazine['cover_url'], '/')) }}" alt="{{ $magazine['edition']['title'] }}" loading="eager" decoding="async">
                        </figure>
                    @endif
                    <div class="min-w-0 space-y-3">
                        <p class="text-sm font-semibold text-red-700">{{ $magazine['edition']['edition_type'] === 'weekly' ? 'সাপ্তাহিক ম্যাগাজিন' : 'মাসিক ম্যাগাজিন' }}</p>
                        <h1 class="break-words text-2xl font-bold leading-snug text-neutral-900 sm:text-4xl">{{ $magazine['edition']['title'] }}</h1>
                        <p class="flex flex-wrap items-center gap-1 text-sm text-neutral-600"><time datetime="{{ $magazine['edition']['period_start'] }}">{{ $magazine['edition']['period_start'] }}</time> – <time datetime="{{ $magazine['edition']['period_end'] }}">{{ $magazine['edition']['period_end'] }}</time></p>
                        @if($magazineSource === 'latest')
                            <div class="space-y-1 rounded border border-neutral-200 bg-neutral-50 p-3" data-magazine-latest-notice>
                                <p class="text-sm font-semibold text-neutral-900">সর্বশেষ প্রকাশিত সংস্করণ</p>
                                <p class="break-words text-sm text-neutral-700">বর্তমান সময়ের পাঠযোগ্য সংস্করণ না থাকায় আগের উপলভ্য সংস্করণটি দেখানো হচ্ছে।</p>
                            </div>
                        @elseif($magazineSource === 'historical')
                            <p class="text-sm font-medium text-neutral-600">নির্বাচিত সংস্করণ</p>
                        @endif
                        @if($magazine['description'] !== null)
                            <p class="whitespace-pre-line break-words text-base leading-relaxed text-neutral-700">{{ $magazine['description'] }}</p>
                        @endif
                    </div>
                </div>
            </header>

            @if(empty($magazineEditionLinks))
                <p class="rounded border border-neutral-200 bg-white p-3 text-sm text-neutral-700" data-magazine-catalog-unavailable>সংস্করণের তালিকা এখন দেখানো যাচ্ছে না। আপনি এই সংখ্যার সংবাদ পড়তে পারেন।</p>
            @endif

            <div class="space-y-4" role="region" aria-labelledby="magazine-article-list-heading" data-magazine-article-list>
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 pb-3">
                    <h2 id="magazine-article-list-heading" class="border-l-4 border-red-700 pl-3 text-xl font-bold text-neutral-900 sm:text-2xl">এই সংখ্যার সংবাদ</h2>
                    <p class="text-sm text-neutral-600" data-magazine-article-count>{{ count($magazine['articles']) }}টি সংবাদ</p>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3" data-magazine-article-grid>
                    @foreach($magazine['articles'] as $article)
                        <article class="min-w-0 overflow-hidden rounded-lg border bg-white {{ $article['role'] === 'featured' ? 'col-span-full border-t-4 border-t-red-700' : ($article['role'] === 'highlighted' ? 'sm:col-span-2 border-red-200 bg-red-50/30' : 'border-neutral-200') }}" data-magazine-role="{{ $article['role'] }}" data-magazine-position="{{ $article['position'] }}" @if($article['role'] === 'featured') data-magazine-featured @elseif($article['role'] === 'highlighted') data-magazine-highlighted @else data-magazine-standard @endif>
                            <a class="block h-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-red-700" href="{{ route('news.show', $article['slug']) }}">
                                @if($article['thumbnail_url'] !== null && is_file(public_path(ltrim($article['thumbnail_url'], '/'))))
                                    <img class="aspect-video w-full object-cover {{ $article['role'] === 'highlighted' ? 'sm:aspect-[2/1]' : '' }}" src="{{ asset(ltrim($article['thumbnail_url'], '/')) }}" alt="" loading="lazy" decoding="async">
                                @endif
                                <div class="space-y-2 p-4 {{ $article['role'] === 'featured' ? 'sm:p-6' : ($article['role'] === 'highlighted' ? 'sm:p-5' : '') }}">
                                    @if($article['role'] !== 'standard')
                                        <p class="text-sm font-semibold text-red-700">{{ $article['role'] === 'featured' ? 'প্রচ্ছদ প্রতিবেদন' : 'বিশেষ সংবাদ' }}</p>
                                    @endif
                                    <h3 class="break-words font-semibold leading-snug text-neutral-900 {{ $article['role'] === 'featured' ? 'text-2xl sm:text-3xl' : ($article['role'] === 'highlighted' ? 'text-xl sm:text-2xl' : 'text-lg') }}">{{ $article['title'] }}</h3>
                                    @if($article['role'] === 'featured' && isset($article['excerpt']))
                                        <p class="break-words text-base leading-relaxed text-neutral-700" data-magazine-featured-excerpt>{{ $article['excerpt'] }}</p>
                                    @endif
                                    <time class="text-xs text-neutral-600" datetime="{{ $article['published_at'] }}">{{ substr($article['published_at'], 0, 10) }}</time>
                                    @if($article['role'] === 'featured')
                                        <p class="pt-2 text-sm font-semibold text-red-700">বিস্তারিত পড়ুন <span aria-hidden="true">→</span></p>
                                    @endif
                                </div>
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        @endcomponent
    </section>
@endsection
