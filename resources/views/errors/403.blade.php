@extends('errors.layout')

@section('title','403 | Forbidden')

@section('content')

    <h1 class="text-7xl font-black text-orange-500">

    403

    </h1>

    <h2 class="mt-5 text-3xl font-bold">

    অনুমতি নেই

    </h2>

    <p class="mt-5 text-gray-600">

    এই পৃষ্ঠাটি দেখার অনুমতি আপনার নেই।

    </p>

    <a
    href="{{ url('/') }}"
    class="mt-8 inline-flex rounded-lg bg-red-600 px-6 py-3 text-white">

    হোম পেজে ফিরে যান

    </a>

@endsection