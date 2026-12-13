@props([
    'tags' => collect(),
    'title' => 'ট্যাগ',
])

@if($tags->isNotEmpty())

    <div class="mt-8 border-t pt-6">

        <div class="flex flex-wrap items-center gap-3">

            <span class="font-semibold text-gray-800">
                {{ $title }}:
            </span>

            @foreach($tags as $tag)

                <a
                    href="{{ route('tag.show', $tag->slug) }}"
                    class="rounded-full border border-gray-300 bg-gray-50 px-3 py-1 text-sm text-gray-700 transition hover:border-red-600 hover:bg-red-50 hover:text-red-600"
                >
                    {{ $tag->name }}
                </a>

            @endforeach

        </div>

    </div>

@endif