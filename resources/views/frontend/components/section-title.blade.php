@props([

    'title',

    'url' => null,

    'urlText' => 'সব খবর',

    'titleClass' => 'text-2xl font-bold',

    'linkTitle' => false,

])

<div class="mb-6 flex items-center justify-between border-b-2 border-gray-200 pb-3">

    @if($linkTitle && $url)
        <div class="flex items-center gap-2">
            <div class="h-10 w-1 bg-red-600"></div>
            <a
                href="{{ $url }}"
                class="{{ $titleClass }} hover:text-red-600 transition"
            >
                {{ $title }}
            </a>
        </div>

    @else

        <h2 class="{{ $titleClass }}">
            {{ $title }}
        </h2>

    @endif

    @if($url)

        <a
            href="{{ $url }}"
            class="text-sm font-semibold text-red-600 hover:underline"
        >
            {{ $urlText }} →
        </a>

    @endif

</div>