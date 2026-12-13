<div x-data="{
        open: false,
        search: '',
        suggestions: [],
        loading: false,
        timer: null,
        requestId: 0,
        fetchSuggestions() {
            clearTimeout(this.timer);
            const query = this.search.trim();
            const id = ++this.requestId;
            if (query.length < 2) {
                this.suggestions = [];
                this.loading = false;
                return;
            }
            this.loading = true;
            this.timer = setTimeout(() => {
                fetch(@js(route('search.suggestions')) + '?q=' + encodeURIComponent(query), {
                    headers: { 'Accept': 'application/json' }
                })
                    .then(response => {
                        if (!response.ok) throw new Error('Search failed');
                        return response.json();
                    })
                    .then(data => {
                        if (id === this.requestId) {
                            this.suggestions = Array.isArray(data) ? data : [];
                        }
                    })
                    .catch(() => {
                        if (id === this.requestId) this.suggestions = [];
                    })
                    .finally(() => {
                        if (id === this.requestId) this.loading = false;
                    });
            }, 300);
        },
        close() {
            this.open = false;
            clearTimeout(this.timer);
            ++this.requestId;
            this.loading = false;
        }
    }" x-init="$watch('open', value => { if (value) $nextTick(() => $refs.searchInput.focus()) })"
    @click.outside="close()" @keydown.escape.stop="if (open) { close(); $refs.searchToggle.focus() }" class="relative">
    <button x-ref="searchToggle" type="button" @click="open ? close() : open = true" :aria-expanded="open.toString()"
        :aria-label="open ? 'Close search' : 'Open search'" aria-controls="frontend-search-panel"
        class="flex h-10 w-10 items-center justify-center rounded-full transition hover:bg-red-50 hover:text-red-600 focus-visible:outline-2 focus-visible:outline-red-600">
        <svg x-show="!open" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" />
        </svg>
        <svg x-show="open" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
            aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>

    <div id="frontend-search-panel" x-show="open" x-cloak x-transition:enter="transition duration-200 ease-out"
        x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="fixed inset-x-4 top-16 z-[60] max-h-[calc(100dvh-5rem)] overflow-y-auto rounded-xl border bg-white text-gray-900 shadow-2xl sm:absolute sm:inset-auto sm:right-0 sm:top-12 sm:w-[min(90vw,40rem)]">
        <div class="p-4">
            <form action="{{ route('search') }}" method="GET" class="flex min-w-0 gap-2 sm:gap-3">
                <input x-ref="searchInput" x-model="search" @input="fetchSuggestions()" type="search" name="q"
                    aria-label="Search news" autocomplete="off" placeholder="Search news..."
                    class="h-11 min-w-0 flex-1 rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500">
                <button type="submit"
                    class="shrink-0 rounded-lg bg-red-600 px-3 text-white transition hover:bg-red-700 sm:px-6">
                    Search
                </button>
            </form>

            <div x-show="search.trim().length >= 2" x-cloak class="mt-4 border-t pt-4">
                <div x-show="loading" role="status" class="py-6 text-center text-sm text-gray-500">
                    Searching...
                </div>
                <div x-show="!loading" class="space-y-1">
                    <template x-for="item in suggestions" :key="item.id">
                        <a :href="`/news/${encodeURIComponent(item.slug)}`"
                            class="flex items-center gap-3 rounded-lg p-2 transition hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-red-600"
                            @click="close()">
                            <img :src="item.image" :alt="item.title || ''"
                                class="h-16 w-16 shrink-0 rounded object-cover" loading="lazy">
                            <div class="min-w-0 flex-1">
                                <h4 class="line-clamp-2 font-semibold text-gray-900" x-text="item.title"></h4>
                                <p class="mt-1 text-xs text-gray-500" x-text="item.date"></p>
                            </div>
                        </a>
                    </template>
                    <div x-show="suggestions.length === 0" class="py-6 text-center text-gray-500">
                        No results found.
                    </div>
                    <form x-show="suggestions.length > 0" action="{{ route('search') }}" method="GET"
                        class="border-t pt-3">
                        <input type="hidden" name="q" :value="search">
                        <button type="submit"
                            class="w-full rounded-md bg-red-600 py-2 text-white transition hover:bg-red-700">
                            View all search results →
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>