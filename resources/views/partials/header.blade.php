@php($headerResolver = app(\App\Services\Frontend\HeaderDesignResolver::class))

@if($headerResolver->isEnabled())
    @include($headerResolver->view())
@endif