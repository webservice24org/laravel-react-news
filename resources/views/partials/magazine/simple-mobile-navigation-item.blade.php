<li>
    @if($item['url'] !== null)
        <a href="{{ $item['url'] }}" @if($item['active']) aria-current="page" @endif
            class="block break-words rounded px-3 py-3 text-base font-medium text-white hover:bg-red-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-white {{ $item['active'] ? 'bg-red-800 font-semibold' : '' }}">{{ $item['title'] }}</a>
    @else
        <span class="block break-words px-3 py-3 text-base font-semibold text-white">{{ $item['title'] }}</span>
    @endif
    @if($item['children'] !== [])
        <ul class="ml-3 border-l border-white/30 pl-2">
            @foreach($item['children'] as $child)
                @include('partials.magazine.simple-mobile-navigation-item', ['item' => $child])
            @endforeach
        </ul>
    @endif
</li>
