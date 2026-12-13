@php
    $channelId = $socials?->youtube_channel_id;
    $layout = $socials?->youtube_subscribe_layout ?? 'default';
    $theme = $socials?->youtube_subscribe_theme ?? 'default';
    $count = $socials?->youtube_subscribe_count ?? 'default';
    $chanel = $socials?->youtube_url;
    
@endphp

@if($channelId)

<div class="bg-white p-4 shadow-sm">

    <h3 class="mb-4 text-lg font-semibold">
        {{ $frontendSettings->yt_widget_title }}
    </h3>

    <div
        class="g-ytsubscribe"
        data-channelid="{{ $channelId }}"
        data-layout="{{ $layout }}"
        data-theme="{{ $theme }}"
        data-count="{{ $count }}">
    </div>

    <div class=" text-center w-full rounded-lg bg-red-600 py-2 font-medium text-white transition hover:bg-red-700">

        <a href="{{$chanel}}" target="_blank" >view chanel</a>
    </div>

</div>

@endif