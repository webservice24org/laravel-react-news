@if($previousNews || $nextNews)

<div class="mt-12 grid gap-6 border-t pt-8 md:grid-cols-2">

    @if($previousNews)

        <a
            href="{{ route('news.show',$previousNews->slug) }}"
            class="rounded border p-4 hover:bg-gray-50">

            <div class="text-sm text-gray-500">

               ← {{ $frontendSettings->previous_news_text }}

            </div>

            <h4 class="font-semibold text-md">

                {{ $previousNews->news_title }}

            </h4>

        </a>

    @endif

    @if($nextNews)

        <a
            href="{{ route('news.show',$nextNews->slug) }}"
            class="rounded border p-4 text-right hover:bg-gray-50">

            <div class="text-sm text-gray-500">

                {{ $frontendSettings->next_news_text }} →

            </div>

            <h4 class="font-semibold text-md">

                {{ $nextNews->news_title }}

            </h4>

        </a>

    @endif

</div>

@endif



