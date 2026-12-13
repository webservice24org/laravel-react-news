<header x-data="{
        mobileOpen: false,
        searchOpen: false,
        search: '',
        suggestions: [],
        loading: false,
        sticky: false,
        timer: null,

        fetchSuggestions() {
            clearTimeout(this.timer);

            if (this.search.length < 2) {
                this.suggestions = [];
                return;
            }

            this.timer = setTimeout(() => {
                this.loading = true;

                fetch(`{{ route('search.suggestions') }}?q=${encodeURIComponent(this.search)}`)
                    .then(res => res.json())
                    .then(data => {
                        this.suggestions = data;
                    })
                    .catch(() => {
                        this.suggestions = [];
                    })
                    .finally(() => {
                        this.loading = false;
                    });
            }, 300);
        }
    }" x-init="
        window.addEventListener('scroll', () => {
            sticky = window.scrollY > 120
        })
    " :class="sticky
        ? 'fixed top-0 left-0 right-0 bg-red-700 shadow-lg animate-slideDown'
        : 'relative bg-red-700'" class="z-50 border-b transition-all duration-300">
    <div class="mx-auto max-w-7xl px-4">

        {{-- Top Nav Bar (Logo + Desktop Nav + Mobile Search) --}}
        <nav class="flex items-center justify-between py-3">

            {{-- Logo --}}
            <a href="{{ route('home') }}" class="shrink-0">
                @if(isset($logos['header']))
                    <img src="{{ asset('storage/' . $logos['header']->path) }}" alt="{{ $logos['header']->alt }}"
                        class="h-10">
                @else
                    <span class="text-2xl font-bold">
                        {{ config('app.name') }}
                    </span>
                @endif
            </a>

            {{-- Desktop Menu --}}
            <div class="hidden lg:flex items-center gap-3">
                <ul class="flex items-center">
                    <li>
                        <a href="{{ route('home') }}"
                            class="flex items-center justify-center px-2 py-1 text-white hover:text-gray-300 transition shrink-0"
                            aria-label="Home">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                        </a>
                    </li>
                    @foreach($menus as $menu)
                        @include('partials.desktop-menu-item', [
                            'menu' => $menu
                        ])
                    @endforeach
                </ul>

                @include('frontend.components.search-dropdown')
            </div>

            {{-- Mobile Search Control --}}
            <div class="flex items-center gap-2 lg:hidden">
                @include('frontend.components.search-dropdown')
            </div>

        </nav>

        {{-- Mobile Horizontal Sliding Menu Bar with Hamburger & Home --}}
        <div class="lg:hidden border-t py-2 flex items-center gap-2">

            {{-- Hamburger Toggle Button --}}
            <button @click="mobileOpen = !mobileOpen"
                class="p-1 text-white hover:text-gray-300 transition shrink-0 border-r pr-2 focus:outline-none"
                aria-label="Toggle menu">
                <svg x-show="!mobileOpen" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>

                <svg x-show="mobileOpen" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            {{-- Scrollable Category Links --}}
            <div
                class="overflow-x-auto [scrollbar-none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden w-full">
                <ul class="flex items-center whitespace-nowrap gap-1">
                    {{-- Home Icon --}}
                    <li>
                        <a href="{{ route('home') }}"
                            class="flex items-center justify-center px-2 py-1 text-white hover:text-gray-300 transition shrink-0"
                            aria-label="Home">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                        </a>
                    </li>

                    @foreach($menus as $menu)
                        <li>
                            <a href="{{ $menu->url ?: '#' }}"
                                class="inline-block px-3 py-1 text-sm font-medium text-white hover:text-gray-300 transition shrink-0">
                                {{ $menu->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Mobile Collapsible Full Drawer (Hamburger Menu) --}}
        <div x-show="mobileOpen" x-transition class="lg:hidden border-t pb-4">
            <ul class="space-y-1 pt-4">
                @foreach($menus as $menu)
                    @include('partials.mobile-menu-item', [
                        'menu' => $menu
                    ])
                @endforeach
            </ul>
        </div>

    </div>
</header>