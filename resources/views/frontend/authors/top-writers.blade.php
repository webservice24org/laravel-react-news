@extends('layouts.frontend')

@section('content')

@include('frontend.partials.seo')

<div class="mx-auto max-w-7xl px-4 py-8">

    @include('frontend.partials.page-header',[
        'title'=>$pageTitle,
        'description'=>'আমাদের নিয়মিত লেখকদের তালিকা'
    ])

    @if($authors->count())

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">

            @foreach($authors as $author)

                <article
                    class="group overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg">

                    {{-- Photo --}}
                    <a href="{{ route('author.show',$author->id) }}">

                        <img
                            src="{{ $author->profile?->profile_photo
                                    ? asset('storage/'.$author->profile?->profile_photo)
                                    : asset('images/default-avatar.png') }}"
                            alt="{{ $author->name }}"
                            class="h-50 w-full object-cover">

                    </a>

                    <div class="p-5">

                        {{-- Name --}}
                        <h3 class="flex items-center gap-2 text-lg font-bold">

                            <a
                                href="{{ route('author.show',$author) }}"
                                class="hover:text-red-600 transition"
                            >
                                {{ $author->name }}
                            </a>

                            @include('frontend.components.verified-badge',[
                                'show'=>$author->is_verified
                            ])

                        </h3>

                        {{-- Designation --}}
                        @if(!empty($author->designation))

                            <p class="mt-1 text-sm text-red-600">

                                {{ $author->designation }}

                            </p>

                        @endif

                        {{-- Bio --}}
                        @if(!empty($author->profile?->about))

                            <p class="mt-3 line-clamp-3 text-sm leading-6 text-gray-600">

                                {{ \Illuminate\Support\Str::limit(strip_tags($author->profile?->about),120) }}

                            </p>

                        @endif

                        {{-- News Count --}}
                        <div class="mt-4 flex items-center justify-between border-t pt-4">

                            <span class="text-sm text-gray-500">

                                
                                {{ bangla_number($author->news_posts_count ?? 0) }}
                                টি সংবাদ

                            </span>

                            <a
                                href="{{ route('author.show',$author->id) }}"
                                class="font-medium text-red-600 hover:underline">

                                সব লেখা →

                            </a>

                        </div>

                    </div>

                </article>

            @endforeach

        </div>

    @else

        @include('frontend.components.empty-state',[
            'title'=>'কোনো লেখক পাওয়া যায়নি',
            'message'=>'এই মুহূর্তে কোনো লেখক উপলব্ধ নেই।'
        ])

    @endif

</div>

@endsection