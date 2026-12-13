<div class="sticky top-24 space-y-5 rounded-xl bg-gray-50 p-2 shadow-sm text-sm">

    <div>

        <strong class="block mb-2">

            লেখক

        </strong>

        @if($news->author)

            <a
                href="{{ route('author.show',$news->author->id) }}"
                class="flex items-center gap-3 rounded-lg border bg-white p-2 hover:bg-gray-50">

                <img
                    src="{{ profile_photo($news->author->profile?->profile_photo) }}"
                    class="h-12 w-12 rounded-full object-cover">

                <div>

                    <div class="font-semibold">

                        {{ $news->author->name }}

                    </div>

                </div>

            </a>

        @endif

    </div>

    <div class="flex items-center gap-2">

        <strong class="text-gray-900">পড়া হয়েছে:</strong>

        <span class="text-gray-600">
            {{ bangla_number($news->view_count) }} বার
        </span>

    </div>

    <div>

        <strong class="text-gray-900">
            প্রকাশের তারিখ
        </strong>

        <div class="mt-1">

            <a
                href="{{ route('archive.show', $news->published_at->format('Y-m-d')) }}"
                class="text-blue-600 hover:underline"
            >
                {{ bangla_date($news->published_at) }}
            </a>

        </div>

    </div>

    <div class="space-y-2 pt-4">

        <a
            href="{{ route('news.download',$news->slug) }}"
            target="_blank"
            class="block rounded bg-gray-200 py-2 text-center hover:bg-gray-300">

            🖨 Download PDF

        </a>

        <button
            onclick="navigator.clipboard.writeText(window.location.href)"
            class="w-full rounded bg-gray-200 py-2 hover:bg-gray-300">

            🔗 Copy Link

        </button>

    </div>

</div>