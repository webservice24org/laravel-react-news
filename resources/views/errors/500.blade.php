@extends('errors.layout')

@section('title','500 | Server Error')

@section('content')

    <h1 class="text-7xl font-black text-red-600">

    500

    </h1>

    <h2 class="mt-5 text-3xl font-bold">

    সার্ভারে সমস্যা হয়েছে

    </h2>

    <p class="mt-5 text-gray-600">

    আমরা সমস্যাটি সমাধানের চেষ্টা করছি।

    অনুগ্রহ করে কিছুক্ষণ পরে আবার চেষ্টা করুন।

    </p>

    <a
    href="{{ url('/') }}"
    class="mt-8 inline-flex rounded-lg bg-red-600 px-6 py-3 text-white">

    হোম পেজ

    </a>

@endsection