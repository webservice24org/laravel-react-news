@extends('errors.layout')

@section('title','404 | Page Not Found')

@section('content')

    <h1 class="text-7xl font-black text-red-600">

    404

    </h1>

    <h2 class="mt-5 text-3xl font-bold">

        404

        আপনি যে সংবাদটি খুঁজছেন সেটি পাওয়া যায়নি।

        ──────────────

        📰 সর্বশেষ সংবাদ

        📰 জনপ্রিয় সংবাদ

        📰 হোম পেজে ফিরে যান

        📰 বিভাগসমূহ

    </h2>

    <p class="mt-5 text-gray-600 leading-8">

        আপনি যে পৃষ্ঠাটি খুঁজছেন সেটি হয় মুছে ফেলা হয়েছে অথবা এর ঠিকানা পরিবর্তন করা হয়েছে।

    </p>

    <div class="mt-8 flex justify-center gap-4">

        <a
        href="{{ url('/') }}"
        class="rounded-lg bg-red-600 px-6 py-3 text-white hover:bg-red-700">

        হোম পেজ

        </a>

        <a
        href="{{ url()->previous() }}"
        class="rounded-lg border px-6 py-3 hover:bg-gray-100">

            আগের পেজ

        </a>

    </div>

@endsection