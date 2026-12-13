<li class="min-w-0 py-1">
    @if($item['url'] !== null)
        <a href="{{ $item['url'] }}" @if($item['active']) aria-current="page" @endif
            class="block break-words rounded px-2 py-2 text-sm font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-red-700 {{ $item['active'] ? 'bg-red-50 text-red-800' : 'text-neutral-800 hover:bg-neutral-100' }}">{{ $item['title'] }}</a>
    @else
        <span class="block break-words px-2 py-2 text-sm font-semibold text-neutral-800">{{ $item['title'] }}</span>
    @endif
    @if($item['children'] !== [])
        <ul class="border-l border-neutral-200 pl-2">
            @foreach($item['children'] as $child)
                @include('partials.magazine.navigation-item', ['item' => $child])
            @endforeach
        </ul>
    @endif
</li>
