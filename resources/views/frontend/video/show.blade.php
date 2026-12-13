@extends('layouts.frontend')

@section('content')

<div class="max-w-7xl mx-auto py-8">

    <div class="grid gap-7 lg:grid-cols-12">

        {{-- Main Content --}}
        <div class="lg:col-span-9 col-span-12">

            <h1 class="text-4xl font-bold leading-tight">
                {{ $video->title }}
            </h1>

             @include('frontend.components.video.video-meta')

            {{-- Player --}}
            <div class="mt-8">

                @switch($video->video_type)

                    @case('youtube')

                        @php
                            preg_match(
                                '/(?:youtu\.be\/|youtube\.com\/watch\?v=|youtube\.com\/embed\/)([^&]+)/',
                                $video->video_url,
                                $matches
                            );

                            $youtubeId = $matches[1] ?? null;
                        @endphp

                        @if($youtubeId)

                            <div class="aspect-video overflow-hidden rounded-xl">

                                <iframe
                                    class="h-full w-full"
                                    src="https://www.youtube.com/embed/{{ $youtubeId }}"
                                    allowfullscreen>
                                </iframe>

                            </div>

                        @endif

                    @break

                    @case('embed')

                        <div class="aspect-video overflow-hidden rounded-xl">

                            {!! $video->video_url !!}

                        </div>

                    @break

                    @case('upload')

                        <video
                            controls
                            class="w-full rounded-xl">

                            <source
                                src="{{ asset('storage/'.$video->video_url) }}">

                        </video>

                    @break

                @endswitch

            </div>

            {{-- Description --}}
            @if($video->description)

                <div class="prose prose-lg mt-8 article-details max-w-none">

                    {!! $video->description !!}

                </div>

            @endif

            @include('frontend.components.video.related-videos')

            

        </div>

        {{-- Right Sidebar --}}

        <aside class="col-span-12 lg:col-span-3">

            @include('frontend.components.video.video-sidebar')
            
            

                

            

        </aside>

    </div>

</div>

@endsection