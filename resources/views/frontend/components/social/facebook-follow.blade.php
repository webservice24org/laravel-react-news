@php
    $pageUrl = $socials?->facebook_page_url;
@endphp

@if($pageUrl)

<div class="bg-white p-4 shadow-sm">

    <h3 class="mb-4 text-lg font-semibold">
        {{ $frontendSettings->fb_widget_title }}
    </h3>

    <div
        class="fb-page"
        data-href="{{ $pageUrl }}"
        data-tabs="timeline"
        data-width=""
        data-height=""
        data-small-header="false"
        data-adapt-container-width="true"
        data-hide-cover="false"
        data-show-facepile="true"
    >
        <blockquote
            cite="{{ $pageUrl }}"
            class="fb-xfbml-parse-ignore"
        >
            <a href="{{ $pageUrl }}" target="_blank" >
                Facebook Page
            </a>
        </blockquote>
    </div>

</div>

@endif