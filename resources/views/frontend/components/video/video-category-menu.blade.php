<div class="mt-5 border-b">

    <div class="flex gap-5 overflow-x-auto whitespace-nowrap pb-2">

        {{-- All Videos --}}
        <a
            href="{{ route('videos.index') }}"
            class="
                border-b-2 pb-2 text-sm font-semibold transition
                {{ request()->routeIs('videos.index')
                    ? 'border-red-600 text-red-600'
                    : 'border-transparent hover:border-gray-300'
                }}
            "
        >
            সব ভিডিও
        </a>

        @foreach($videoCategories as $category)

            <a
                href="{{ route(
                    'videos.category',
                    $category->slug
                ) }}"
                class="
                    border-b-2 pb-2 text-sm font-semibold transition
                    {{
                        request()->route('slug') === $category->slug
                        ? 'border-red-600 text-red-600'
                        : 'border-transparent hover:border-gray-300'
                    }}
                "
            >
                {{ $category->name }}
            </a>

        @endforeach

    </div>

</div>

