<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="csrf-token" content="{{ csrf_token() }}">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

<style>
    html {
        background-color: oklch(1 0 0);
    }

    html.dark {
        background-color: oklch(0.145 0 0);
    }
</style>

@php
    $favicon = isset($logos['FAVICON'])
        ? asset('storage/' . $logos['FAVICON']->path)
        : asset('favicon.ico');
@endphp

<link rel="icon" href="{{ $favicon }}" sizes="any">
<link rel="shortcut icon" href="{{ $favicon }}">
<link rel="apple-touch-icon" href="{{ $favicon }}">

@include('frontend.partials.seo')

@vite([
    'resources/css/app.css',
    'resources/js/frontend.js',
])

