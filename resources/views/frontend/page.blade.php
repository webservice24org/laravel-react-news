@extends('layouts.frontend')

@section('content')

@include('frontend.partials.seo')

{{-- Hero --}}
<div class="border-b bg-gray-100">
    <div class="mx-auto max-w-7xl px-4 py-10 text-center">

        <h1 class="text-4xl font-bold text-gray-800">
            {{ $page->title }}
        </h1>

    </div>
</div>

<div class="mx-auto max-w-7xl px-4 py-10">

    @php
        $layout = $page->layout ?? 'default';
    @endphp

    {{-- ===============================
        DEFAULT
    =============================== --}}
    @if($layout === 'default')

        <div class="mx-auto max-w-4xl">

            @if($page->thumbnail)

                <img
                    src="{{ asset('storage/'.$page->thumbnail) }}"
                    alt="{{ $page->title }}"
                    class="mb-6 w-full rounded-lg"
                >

            @endif

            <div class="prose max-w-none">

                {!! $page->content !!}

            </div>

        </div>

    {{-- ===============================
        LEFT SIDEBAR
    =============================== --}}
    @elseif($layout === 'sidebar-left')

        <div class="grid grid-cols-12 gap-8">

            <aside class="col-span-12 lg:col-span-3">

                <div class="sticky top-24 space-y-8">

                    @include('frontend.sidebar.latest-news')

                    @include('frontend.sidebar.most-viewed')

                </div>

            </aside>

            <main class="col-span-12 lg:col-span-9">

                @if($page->thumbnail)

                    <img
                        src="{{ asset('storage/'.$page->thumbnail) }}"
                        alt="{{ $page->title }}"
                        class="mb-6 w-full rounded-lg"
                    >

                @endif

                <div class="prose max-w-none">

                    {!! $page->content !!}

                </div>

            </main>

        </div>

    {{-- ===============================
        RIGHT SIDEBAR
    =============================== --}}
    @elseif($layout === 'sidebar-right')

        <div class="grid grid-cols-12 gap-8">

            <main class="col-span-12 lg:col-span-9">

                @if($page->thumbnail)

                    <img
                        src="{{ asset('storage/'.$page->thumbnail) }}"
                        alt="{{ $page->title }}"
                        class="mb-6 w-full rounded-lg"
                    >

                @endif

                <div class="prose max-w-none">

                    {!! $page->content !!}

                </div>

            </main>

            <aside class="col-span-12 lg:col-span-3">

                <div class="sticky top-24 space-y-8">

                    @include('frontend.sidebar.latest-news')

                    @include('frontend.sidebar.most-viewed')

                </div>

            </aside>

        </div>

    @endif

</div>

@endsection