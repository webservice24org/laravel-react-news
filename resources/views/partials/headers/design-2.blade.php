<div x-data="{
        mobileOpen: false,

    }" @keydown.escape.window="mobileOpen = false"
    x-init="const mq = window.matchMedia('(min-width: 1024px)'); mq.addEventListener('change', () => { if (mq.matches) mobileOpen = false })"
    class="contents">
    {{-- White masthead --}}
    <div class="border-b border-gray-200 bg-white">
        <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
            <div
                class="grid min-h-20 grid-cols-[minmax(0,1fr)_auto_auto] items-center gap-2 py-3 sm:min-h-28 sm:grid-cols-3 sm:gap-3 sm:py-4">

                {{-- Left: date (desktop/tablet only) --}}
                <div class="hidden sm:block">
                    <time datetime="{{ now()->toDateString() }}" class="text-sm font-medium text-gray-700">
                        {{ \App\Helpers\DateHelper::displayDate(now()) }}
                    </time>

                    <p class="mt-1 text-xs text-gray-500">
                        ঢাকা, বাংলাদেশ
                    </p>
                </div>



                {{-- Center: logo --}}
                <a href="{{ route('home') }}" class="flex min-w-0 items-center justify-start sm:justify-center"
                    aria-label="{{ config('app.name') }} - Home">

                    @if (isset($logos['header']))
                        <img src="{{ asset('storage/' . $logos['header']->path) }}"
                            alt="{{ $logos['header']->alt ?: config('app.name') }}"
                            class="max-h-12 w-auto max-w-full object-contain sm:max-h-20 lg:max-h-24">
                    @else
                        <span class="text-left text-lg font-extrabold text-red-700 sm:text-center sm:text-2xl">
                            {{ config('app.name') }}
                        </span>
                    @endif
                </a>

                {{-- Right: English, social links and search --}}
                <div class="flex min-w-0 items-center justify-end gap-2 sm:gap-4">

                    {{-- English button: visible on mobile and desktop --}}
                    <a href="https://thenationalpost.net" target="_blank" rel="noopener noreferrer"
                        class="inline-flex shrink-0 items-center justify-center rounded-md bg-red-600 px-2.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 sm:px-5 sm:text-sm">
                        বাংলা
                    </a>

                    {{-- Social links: desktop only --}}
                    <div class="hidden lg:block">
                        @include('partials.footer-social')
                    </div>

                    {{-- Search icon/dropdown --}}
                    <div class="flex shrink-0 items-center text-gray-800">
                        @include('frontend.components.search-dropdown')
                    </div>
                </div>

            </div>
        </div>
    </div>


    {{-- Red navigation: sticky on scroll --}}
    <div class="sticky top-0 z-50 w-full bg-red-700 shadow-sm">
        <div class="mx-auto max-w-7xl px-4">
            {{-- Desktop navigation --}}
            <nav class="hidden min-h-14 items-center lg:flex" aria-label="Main navigation">
                <ul class="flex flex-wrap items-center">
                    <li>
                        <a href="{{ route('home') }}" aria-label="Home"
                            class="flex items-center px-3 py-3 text-white transition hover:bg-red-800 focus-visible:outline-2 focus-visible:outline-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10" />
                            </svg>
                        </a>
                    </li>

                    @foreach ($menus as $menu)
                        @include('partials.desktop-menu-item', [
                            'menu' => $menu
                        ])
                    @endforeach
                </ul>
            </nav>

            {{-- Mobile navigation --}}
            <div class="flex min-h-12 min-w-0 items-center gap-2 lg:hidden">
                <button type="button" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen.toString()"
                    aria-controls="design-two-mobile-menu"
                    :aria-label="mobileOpen ? 'Close navigation' : 'Open navigation'"
                    class="shrink-0 border-r border-red-500 p-2 text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <svg x-show="!mobileOpen" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>

                    <svg x-show="mobileOpen" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>

                <div class="min-w-0 flex-1 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    <ul class="flex items-center gap-1 whitespace-nowrap">
                        <li>
                            <a href="{{ route('home') }}" aria-label="Home" class="inline-flex px-3 py-2 text-white">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10" />
                                </svg>
                            </a>
                        </li>

                        @foreach ($menus as $menu)
                            <li>
                                <a href="{{ $menu->url ?: '#' }}"
                                    class="inline-block px-3 py-2 text-sm font-medium text-white hover:text-gray-200">
                                    {{ $menu->title }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Mobile collapsible menu --}}
            <nav id="design-two-mobile-menu" x-show="mobileOpen" x-cloak x-transition aria-label="Mobile navigation"
                class="max-h-[calc(100dvh-3rem)] overflow-y-auto overscroll-contain border-t border-red-600 pb-4 lg:hidden">
                <ul class="space-y-1 pt-3">
                    @foreach ($menus as $menu)
                        @include('partials.mobile-menu-item', [
                            'menu' => $menu
                        ])
                    @endforeach
                </ul>
            </nav>
        </div>
    </div>
</div>