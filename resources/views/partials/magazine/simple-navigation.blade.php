{{-- Simple Magazine navigation: retain the desktop menu and provide a compact mobile bar. --}}
<div class="hidden w-full lg:block">
    @include('partials.magazine.navigation', ['items' => $items])
</div>

<nav class="w-full lg:hidden" aria-label="বিভাগসমূহ" data-simple-magazine-mobile-navigation>
    <div class="flex h-14 min-w-0 items-center overflow-hidden rounded-lg bg-red-700 text-white shadow-sm">
        <details class="relative z-20 h-full shrink-0">
            <summary
                class="flex h-full w-14 cursor-pointer list-none items-center justify-center border-r border-white/40 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-3px] focus-visible:outline-white [&::-webkit-details-marker]:hidden"
                aria-label="সব বিভাগ দেখুন" title="সব বিভাগ দেখুন">
                <svg aria-hidden="true" viewBox="0 0 24 24" class="h-6 w-6 fill-none stroke-current" stroke-width="2"
                    stroke-linecap="round">
                    <path d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </summary>
            <div class="absolute left-0 top-full z-30 mt-1 max-h-[70vh] w-72 max-w-[85vw] overflow-y-auto rounded-lg border border-neutral-200 bg-white p-2 text-neutral-900 shadow-xl">
                <ul class="divide-y divide-neutral-100">
                    @foreach($items as $item)
                        @include('partials.magazine.navigation-item', ['item' => $item])
                    @endforeach
                </ul>
            </div>
        </details>

        <a href="{{ url('/') }}"
            class="flex h-full w-12 shrink-0 items-center justify-center focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-3px] focus-visible:outline-white"
            aria-label="হোম" title="হোম">
            <svg aria-hidden="true" viewBox="0 0 24 24" class="h-5 w-5 fill-none stroke-current" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 10 9-7 9 7"></path>
                <path d="M5 9v11h14V9M9 20v-7h6v7"></path>
            </svg>
        </a>

        <div class="flex h-full min-w-0 flex-1 items-center gap-1 overflow-x-auto overscroll-x-contain whitespace-nowrap px-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
            aria-label="বিভাগের লিংক">
            @foreach($items as $item)
                @if($item['url'] !== null)
                    <a href="{{ $item['url'] }}"
                        @if($item['active']) aria-current="page" @endif
                        class="shrink-0 rounded px-3 py-2 text-sm font-semibold text-white transition hover:bg-red-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-white {{ $item['active'] ? 'bg-red-800' : '' }}">
                        {{ $item['title'] }}
                    </a>
                @endif
            @endforeach
        </div>
    </div>
</nav>
