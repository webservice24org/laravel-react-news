<nav aria-label="বিভাগসমূহ" class="min-w-0 rounded-lg border border-neutral-200 bg-white" data-magazine-navigation>
    <details open>
        <summary class="cursor-pointer break-words rounded-t-lg bg-red-700 px-3 py-3 font-semibold text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-red-900">বিভাগসমূহ</summary>
        <ul class="divide-y divide-neutral-100 px-2 py-1">
            @foreach($items as $item)
                @include('partials.magazine.navigation-item', ['item' => $item])
            @endforeach
        </ul>
    </details>
</nav>
