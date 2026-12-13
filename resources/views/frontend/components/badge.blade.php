@props([
    'text',
    'type' => 'category',
])

@php

$classes = match ($type) {

    'breaking' => 'bg-red-600 text-white',

    'live' => 'bg-green-600 text-white animate-pulse',

    'featured' => 'bg-purple-600 text-white',

    default => 'bg-gray-100 text-gray-700',

};

@endphp

<span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $classes }}">

    {{ $text }}

</span>