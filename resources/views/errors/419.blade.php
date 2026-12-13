@extends('errors.layout')

@section('title','419 | Session Expired')

@section('content')

    <h1 class="text-7xl font-black text-yellow-500">

    419

    </h1>

    <h2 class="mt-5 text-3xl font-bold">

    সেশন শেষ হয়েছে

    </h2>

    <p class="mt-5 text-gray-600">

    অনুগ্রহ করে আবার চেষ্টা করুন।

    </p>

    <button
    onclick="location.reload()"
    class="mt-8 rounded-lg bg-red-600 px-6 py-3 text-white">

    রিফ্রেশ করুন

    </button>

@endsection