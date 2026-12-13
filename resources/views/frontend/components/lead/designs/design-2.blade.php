@php
    $leadItems = collect($leadNews ?? [])->values();

    // First item is the main headline. The next four are split between side columns.
    $featuredNews = $leadItems->get(0);
    $leftNews = $leadItems->slice(1, 2)->values();
    $rightNews = $leadItems->slice(3, 2)->values();

    // Side stories are shown below the main story on mobile/tablet.
    $supportingNews = $leftNews->concat($rightNews)->values();
@endphp

@if ($featuredNews)
    <section class="mx-auto w-full max-w-7xl min-w-0 px-4 py-5 sm:px-6 lg:px-8" aria-labelledby="lead-news-heading">
        <h2 id="lead-news-heading" class="sr-only">প্রধান সংবাদ</h2>

        {{-- DESKTOP: LEFT (25%) / CENTER (50%) / RIGHT (25%) --}}
        <div class="grid min-w-0 grid-cols-1 gap-5 lg:grid-cols-4 lg:items-start xl:gap-6">
            {{-- LEFT COLUMN --}}
            <aside class="hidden min-w-0 lg:col-span-1 lg:block" aria-label="বাম পাশের সংবাদ">
                <div class="space-y-5">
                    @foreach ($leftNews as $item)
                        <article class="group min-w-0 border-b border-gray-200 pb-5 last:border-b-0 last:pb-0">
                            <a href="{{ route('news.show', $item->slug) }}"
                                class="block min-w-0 overflow-hidden rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700"
                                aria-label="{{ $item->news_title }}">
                                <img src="{{ news_thumbnail($item->news_thumbnail) }}" alt="" loading="lazy" decoding="async"
                                    class="aspect-[16/10] w-full bg-gray-100 object-cover transition-transform duration-300 motion-safe:group-hover:scale-[1.02] motion-reduce:transition-none">
                            </a>

                            <h3 class="mt-3 line-clamp-3 break-words text-[17px] font-bold leading-7 text-gray-950">
                                <a href="{{ route('news.show', $item->slug) }}"
                                    class="transition-colors hover:text-red-700 focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">
                                    {{ $item->news_title }}
                                </a>
                            </h3>

                            <p class="mt-2 line-clamp-2 break-words text-sm leading-6 text-gray-600">
                                {{ excerpt($item->news_description, 18) }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </aside>

            {{-- CENTER FEATURED ARTICLE --}}
            <article class="group min-w-0 lg:col-span-2">
                <div class="flex h-full min-w-0 flex-col bg-gray-50">
                    <a href="{{ route('news.show', $featuredNews->slug) }}"
                        class="block min-w-0 overflow-hidden focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700"
                        aria-label="{{ $featuredNews->news_title }}">
                        <img src="{{ news_thumbnail($featuredNews->news_thumbnail) }}" alt="" loading="eager"
                            fetchpriority="high" decoding="async"
                            class="aspect-[16/10] w-full bg-gray-200 object-cover transition-transform duration-300 motion-safe:group-hover:scale-[1.01] motion-reduce:transition-none">
                    </a>

                    <div class="min-w-0 flex-1 px-4 pb-5 pt-4 sm:px-5">
                        @if (filled($featuredNews->top_title ?? null))
                            <p class="mb-2 break-words text-sm font-semibold text-red-700">
                                {{ $featuredNews->top_title }}
                            </p>
                        @endif

                        <h3
                            class="break-words text-2xl font-extrabold leading-tight text-gray-950 sm:text-[30px] sm:leading-[1.4] lg:text-[30px] xl:text-[35px]">
                            <a href="{{ route('news.show', $featuredNews->slug) }}"
                                class="transition-colors hover:text-red-700 focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">
                                {{ $featuredNews->news_title }}
                            </a>
                        </h3>

                        <p
                            class="mt-3 line-clamp-4 break-words text-[15px] leading-7 text-gray-700 sm:text-base sm:leading-8">
                            {{ excerpt($featuredNews->news_description, 35) }}
                        </p>
                    </div>
                </div>
            </article>

            {{-- RIGHT COLUMN --}}
            <aside class="hidden min-w-0 lg:col-span-1 lg:block" aria-label="ডান পাশের সংবাদ">
                <div class="space-y-5">
                    @foreach ($rightNews as $item)
                        <article class="group min-w-0 border-b border-gray-200 pb-5 last:border-b-0 last:pb-0">
                            <a href="{{ route('news.show', $item->slug) }}"
                                class="block min-w-0 overflow-hidden rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700"
                                aria-label="{{ $item->news_title }}">
                                <img src="{{ news_thumbnail($item->news_thumbnail) }}" alt="" loading="lazy" decoding="async"
                                    class="aspect-[16/10] w-full bg-gray-100 object-cover transition-transform duration-300 motion-safe:group-hover:scale-[1.02] motion-reduce:transition-none">
                            </a>

                            <h3 class="mt-3 line-clamp-3 break-words text-[17px] font-bold leading-7 text-gray-950">
                                <a href="{{ route('news.show', $item->slug) }}"
                                    class="transition-colors hover:text-red-700 focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">
                                    {{ $item->news_title }}
                                </a>
                            </h3>

                            <p class="mt-2 line-clamp-2 break-words text-sm leading-6 text-gray-600">
                                {{ excerpt($item->news_description, 18) }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </aside>
        </div>

        {{-- MOBILE + TABLET: SIDE STORIES DISPLAY UNDER THE FEATURED STORY --}}
        @if ($supportingNews->isNotEmpty())
            <div class="mt-5 grid min-w-0 grid-cols-1 gap-x-4 gap-y-5 sm:grid-cols-2 lg:hidden">
                @foreach ($supportingNews as $item)
                    <article class="group flex min-w-0 gap-3 border-b border-gray-200 pb-4 sm:gap-4">
                        <a href="{{ route('news.show', $item->slug) }}"
                            class="block w-28 min-w-0 shrink-0 overflow-hidden rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 sm:w-36"
                            aria-label="{{ $item->news_title }}">
                            <img src="{{ news_thumbnail($item->news_thumbnail) }}" alt="" loading="lazy" decoding="async"
                                class="aspect-[4/3] h-full w-full bg-gray-100 object-cover">
                        </a>

                        <div class="min-w-0 flex-1">
                            <h3 class="line-clamp-3 break-words text-sm font-bold leading-6 text-gray-950 sm:text-base">
                                <a href="{{ route('news.show', $item->slug) }}"
                                    class="transition-colors hover:text-red-700 focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">
                                    {{ $item->news_title }}
                                </a>
                            </h3>

                            <p class="mt-1 line-clamp-2 break-words text-xs leading-5 text-gray-600 sm:text-sm">
                                {{ excerpt($item->news_description, 18) }}
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endif