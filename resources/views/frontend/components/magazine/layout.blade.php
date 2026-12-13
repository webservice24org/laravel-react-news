{{-- Trusted Blade slots only; never populate slots from request or database HTML. --}}
@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/magazine-responsive.css') }}">
    @endpush
@endonce
@php
    $hasTopOne = isset($topOne) && trim((string) $topOne) !== '';
    $hasTopTwo = isset($topTwo) && trim((string) $topTwo) !== '';
    $hasNavigation = isset($navigation) && trim((string) $navigation) !== '';
    $hasRight = isset($rightAds) && trim((string) $rightAds) !== '';
    $columns = $hasNavigation && $hasRight
        ? 'lg:grid-cols-[minmax(0,1fr)_minmax(0,3fr)_minmax(0,1.2fr)]'
        : ($hasNavigation ? 'lg:grid-cols-[minmax(0,1fr)_minmax(0,4fr)]' : ($hasRight ? 'lg:grid-cols-[minmax(0,3fr)_minmax(0,1.2fr)]' : 'grid-cols-1'));
@endphp
<div class="min-w-0 space-y-6" data-magazine-layout="foundation">
    @if($hasTopOne || $hasTopTwo)
        <div class="grid min-w-0 grid-cols-1 gap-4 {{ $hasTopOne && $hasTopTwo ? 'sm:grid-cols-2' : '' }}" data-magazine-top-banners>
            @if($hasTopOne)
                <div class="min-w-0" data-magazine-slot="top-one">{{ $topOne }}</div>
            @endif
            @if($hasTopTwo)
                <div class="min-w-0" data-magazine-slot="top-two">{{ $topTwo }}</div>
            @endif
        </div>
    @endif
    <div class="grid min-w-0 grid-cols-1 items-start gap-6 {{ $columns }}" data-magazine-columns data-magazine-has-navigation="{{ $hasNavigation ? 'yes' : 'no' }}" data-magazine-has-right="{{ $hasRight ? 'yes' : 'no' }}">
        @if($hasNavigation)
            <aside class="min-w-0" aria-label="ম্যাগাজিন নেভিগেশন" data-magazine-slot="navigation">{{ $navigation }}</aside>
        @endif
        <div class="min-w-0 space-y-6" data-magazine-content>
            @if(isset($editionSelector) && trim((string) $editionSelector) !== '')
                <div class="min-w-0" data-magazine-slot="edition-selector">{{ $editionSelector }}</div>
            @endif
            @if(isset($centerAd) && trim((string) $centerAd) !== '')
                <div class="min-w-0" data-magazine-slot="center-ad">{{ $centerAd }}</div>
            @endif
            {{ $slot }}
        </div>
        @if($hasRight)
            <aside class="min-w-0 space-y-4" aria-label="বিজ্ঞাপন" data-magazine-slot="right-ads">{{ $rightAds }}</aside>
        @endif
    </div>
</div>
