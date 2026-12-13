@extends('layouts.frontend')

@section('content')

    @include('frontend.partials.seo')

    @include('frontend.partials.structured-data')

    <div class="mx-auto max-w-7xl px-4 py-8">


        <div class="grid grid-cols-12 gap-6">

            {{-- Left Meta Sidebar --}}

            <aside class="hidden col-span-12 lg:col-span-2">

                @include('frontend.news.meta-sidebar')

            </aside>

            {{-- Main Article --}}

            <main class="col-span-12 lg:col-span-9">

                @include('frontend.news.article')

            </main>

            {{-- Right Sidebar --}}

            <aside class="col-span-12 lg:col-span-3">

                <div class="sticky top-24 space-y-6">
                    @include('frontend.components.date-archive')

                    @include('frontend.sidebar.latest-news')

                    @include('frontend.sidebar.most-viewed')


                </div>

            </aside>

        </div>

    </div>

@endsection