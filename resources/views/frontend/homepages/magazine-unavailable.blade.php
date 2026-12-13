@extends('layouts.frontend')

@section('content')
    @component('frontend.components.magazine.layout')
        <section class="space-y-4 rounded-lg border border-neutral-200 bg-white p-4 sm:p-6" aria-labelledby="magazine-unavailable-heading" data-magazine-unavailable>
            <p class="text-sm font-semibold text-red-700">ম্যাগাজিন</p>
            <h1 id="magazine-unavailable-heading" class="break-words text-2xl font-bold text-neutral-900">সংস্করণটি পাওয়া যাচ্ছে না</h1>
            <p class="break-words text-neutral-700">নির্বাচিত সংস্করণটি বর্তমানে প্রকাশিত ও পাঠযোগ্য নয়।</p>
            <a class="inline-flex min-h-11 items-center rounded border border-red-700 px-3 py-2 font-semibold text-red-700 underline focus-visible:outline" href="{{ route('home') }}">বর্তমান প্রচ্ছদে ফিরে যান</a>
        </section>
        @if(!empty($magazineEditionLinks))
            <div class="min-w-0" data-magazine-recovery-editions>
                <p class="mb-3 text-sm text-neutral-700">অন্য উপলভ্য সংস্করণ বেছে নিতে পারেন।</p>
                @include('partials.magazine.edition-selector', ['links' => $magazineEditionLinks, 'selectedKey' => null])
            </div>
        @else
            <p class="rounded border border-neutral-200 bg-white p-4 text-sm text-neutral-700" data-magazine-no-recovery-editions>এখন দেখানোর মতো অন্য কোনো সংস্করণ তালিকায় নেই। বর্তমান প্রচ্ছদে ফিরে সংবাদ পড়তে পারেন।</p>
        @endif
    @endcomponent
@endsection
