<section class="w-full min-w-0 py-6" aria-labelledby="news-comments-heading">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-4">
        <h2 id="news-comments-heading" class="text-xl font-bold text-gray-950 sm:text-2xl">
            পাঠকের মন্তব্য
        </h2>
        <span class="text-sm text-gray-500">
            {{ $comments->total() }} টি অনুমোদিত মূল মন্তব্য
        </span>
    </div>

    @forelse ($comments as $comment)
        <article class="min-w-0 border-b border-gray-200 py-5">
            <div class="flex min-w-0 items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-100 font-bold text-gray-600"
                     aria-hidden="true">
                    {{ mb_substr($comment->guest_name, 0, 1) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <h3 class="break-words font-semibold text-gray-950">{{ $comment->guest_name }}</h3>
                        <time datetime="{{ $comment->created_at->toIso8601String() }}" class="text-xs text-gray-500">
                            {{ $comment->created_at->locale('bn')->diffForHumans() }}
                        </time>
                    </div>

                    <p class="mt-2 whitespace-pre-line break-words text-sm leading-7 text-gray-700">{{ $comment->body }}</p>

                    <button type="button"
                            class="news-comment-reply mt-3 inline-flex min-h-10 items-center rounded px-2 py-1 text-sm font-semibold text-red-700 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                            data-comment-id="{{ $comment->id }}"
                            data-comment-author="{{ $comment->guest_name }}"
                            aria-label="{{ $comment->guest_name }}-এর মন্তব্যের উত্তর দিন">
                        উত্তর দিন
                    </button>

                    @if ($comment->approvedReplies->isNotEmpty())
                        <div class="mt-5 space-y-4 border-l-2 border-gray-200 pl-3 sm:pl-6" aria-label="অনুমোদিত উত্তর">
                            @foreach ($comment->approvedReplies as $reply)
                                <article class="min-w-0 rounded-lg bg-gray-50 p-3 sm:p-4">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <h4 class="break-words font-semibold text-gray-900">{{ $reply->guest_name }}</h4>
                                        <time datetime="{{ $reply->created_at->toIso8601String() }}" class="text-xs text-gray-500">
                                            {{ $reply->created_at->locale('bn')->diffForHumans() }}
                                        </time>
                                    </div>
                                    <p class="mt-2 whitespace-pre-line break-words text-sm leading-7 text-gray-700">{{ $reply->body }}</p>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <div class="rounded-lg border border-dashed border-gray-200 px-4 py-10 text-center sm:px-6">
            <p class="text-gray-600">এখনো কোনো অনুমোদিত মন্তব্য নেই।</p>
            <p class="mt-2 text-sm text-gray-500">আপনার মতামত জানাতে পারেন।</p>
        </div>
    @endforelse

    @if ($comments->hasPages())
        <nav class="mt-8" aria-label="মন্তব্যের পৃষ্ঠা পরিবর্তন">
            {{ $comments->links() }}
        </nav>
    @endif

    <div id="comment-form-location" class="mt-8 scroll-mt-24">
        @include('frontend.comments.form', ['newsPost' => $newsPost])
    </div>
</section>
