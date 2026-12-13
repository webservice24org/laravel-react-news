@php
    $commentSubmitUrl = route('news.comments.store', $newsPost->slug);
@endphp

<div id="guest-comment-form-wrapper" class="min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
    <div id="comment-reply-indicator"
         class="mb-5 hidden items-center justify-between gap-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3"
         role="status" aria-live="polite">
        <span id="comment-reply-label" class="min-w-0 break-words text-sm font-medium text-blue-900"></span>
        <button type="button" id="comment-cancel-reply"
                class="shrink-0 rounded px-2 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
            বাতিল
        </button>
    </div>

    <h3 class="mb-2 text-lg font-bold text-gray-950">আপনার মন্তব্য লিখুন</h3>
    <p class="mb-5 text-sm leading-6 text-gray-600">
        মন্তব্য প্রকাশের আগে কর্তৃপক্ষের অনুমোদন প্রয়োজন। আপনার ইমেইল ঠিকানা প্রকাশ করা হবে না।
    </p>

    @if (session('comment_success'))
        <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
            {{ session('comment_success') }}
        </div>
    @endif

    @if ($errors->any())
        <div id="comment-validation-summary" class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
            <p class="font-semibold">মন্তব্য জমা দেওয়া যায়নি।</p>
            <p class="mt-1">অনুগ্রহ করে নিচের তথ্যগুলো সংশোধন করুন।</p>
            @if ($errors->has('news') || $errors->has('parent_id'))
                <p class="mt-2">{{ $errors->first('news') ?: $errors->first('parent_id') }}</p>
            @endif
        </div>
    @endif

    <form id="news-comment-form" method="POST" action="{{ $commentSubmitUrl }}" class="space-y-5">
        @csrf
        <input type="hidden" name="parent_id" id="comment-parent-id" value="{{ old('parent_id', '') }}">

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div class="min-w-0">
                <label for="comment-guest-name" class="mb-2 block text-sm font-semibold text-gray-800">
                    আপনার নাম <span class="text-red-600" aria-hidden="true">*</span>
                </label>
                <input id="comment-guest-name" name="guest_name" type="text" autocomplete="name"
                       value="{{ old('guest_name', '') }}" maxlength="100" minlength="2" required
                       @if ($errors->has('guest_name')) aria-invalid="true" @endif
                       aria-describedby="comment-error-guest_name"
                       class="block w-full min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-3 text-base text-gray-950 outline-none transition focus:border-red-600 focus:ring-2 focus:ring-red-100"
                       placeholder="আপনার নাম লিখুন">
                <p id="comment-error-guest_name" class="mt-1 {{ $errors->has('guest_name') ? '' : 'hidden' }} text-sm text-red-600" role="alert">{{ $errors->first('guest_name') }}</p>
            </div>

            <div class="min-w-0">
                <label for="comment-guest-email" class="mb-2 block text-sm font-semibold text-gray-800">
                    ইমেইল ঠিকানা <span class="text-red-600" aria-hidden="true">*</span>
                </label>
                <input id="comment-guest-email" name="guest_email" type="email" autocomplete="email"
                       value="{{ old('guest_email', '') }}" maxlength="254" required
                       @if ($errors->has('guest_email')) aria-invalid="true" @endif
                       aria-describedby="comment-error-guest_email"
                       class="block w-full min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-3 text-base text-gray-950 outline-none transition focus:border-red-600 focus:ring-2 focus:ring-red-100"
                       placeholder="example@email.com">
                <p id="comment-error-guest_email" class="mt-1 {{ $errors->has('guest_email') ? '' : 'hidden' }} text-sm text-red-600" role="alert">{{ $errors->first('guest_email') }}</p>
            </div>
        </div>

        <div>
            <label for="comment-body" class="mb-2 block text-sm font-semibold text-gray-800">
                মন্তব্য <span class="text-red-600" aria-hidden="true">*</span>
            </label>
            <textarea id="comment-body" name="body" rows="5" minlength="3" maxlength="3000" required
                      aria-describedby="comment-character-count comment-error-body"
                      @if ($errors->has('body')) aria-invalid="true" @endif
                      class="block w-full min-w-0 resize-y rounded-lg border border-gray-300 bg-white px-3 py-3 text-base leading-7 text-gray-950 outline-none transition focus:border-red-600 focus:ring-2 focus:ring-red-100"
                      placeholder="সংবাদ সম্পর্কে আপনার মতামত লিখুন...">{{ old('body', '') }}</textarea>
            <div class="mt-2 flex flex-wrap items-start justify-between gap-2">
                <p id="comment-error-body" class="{{ $errors->has('body') ? '' : 'hidden' }} text-sm text-red-600" role="alert">{{ $errors->first('body') }}</p>
                <span id="comment-character-count" class="ml-auto text-xs text-gray-500">০ / ৩০০০</span>
            </div>
        </div>

        <div id="comment-form-message" class="hidden rounded-lg px-4 py-3 text-sm leading-6"
             role="status" aria-live="polite" aria-atomic="true" tabindex="-1"></div>

        <div class="flex justify-end">
            <button id="comment-submit-button" type="submit"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-red-700 px-6 py-3 font-semibold text-white transition hover:bg-red-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto">
                <span id="comment-submit-label">মন্তব্য জমা দিন</span>
            </button>
        </div>
    </form>
</div>
