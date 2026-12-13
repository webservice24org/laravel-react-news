@if(!empty($items))

<nav class="mb-6 text-sm text-gray-500">

    <ol class="flex flex-wrap items-center gap-2">

        <li>
            <a
                href="{{ route('home') }}"
                class="hover:text-red-600 transition"
            >
                হোম
            </a>
        </li>

        @foreach($items as $item)

            <li>/</li>

            <li>

                @if(!$loop->last)

                    <a
                        href="{{ $item['url'] }}"
                        class="hover:text-red-600 transition"
                    >
                        {{ $item['title'] }}
                    </a>

                @else

                    <span class="font-semibold text-gray-800">

                        {{ $item['title'] }}

                    </span>

                @endif

            </li>

        @endforeach

    </ol>

</nav>

@endif