@php($dimensions = \App\Domain\Magazine\MagazineImageDimensions::banner($banner['image']))
<div class="min-w-0 overflow-hidden" data-magazine-banner>
    @if($banner['url'] !== null)
        <a class="block focus-visible:outline focus-visible:outline-2 focus-visible:outline-red-700" href="{{ $banner['url'] }}" target="_blank" rel="noopener noreferrer sponsored">
    @endif
    <img class="block h-auto max-w-full w-full object-contain" src="{{ asset('storage/'.$banner['image']) }}" alt="বিজ্ঞাপন" @if($dimensions !== null) width="{{ $dimensions['width'] }}" height="{{ $dimensions['height'] }}" @endif loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" decoding="async">
    @if($banner['url'] !== null)
        </a>
    @endif
</div>
