@php
    $hasChildren = $menu->childrenRecursive && $menu->childrenRecursive->count() > 0;
    $isRoot = !isset($isNested) || !$isNested;
@endphp

<li x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @focusin="open = true"
    @focusout="if (! $el.contains($event.relatedTarget)) open = false"
    @keydown.escape.stop="open = false; $el.querySelector('a')?.focus()" class="relative {{ $isRoot ? '' : 'w-full' }}">
    <a href="{{ $menu->url ?: '#' }}" @if ($hasChildren) :aria-expanded="open.toString()" aria-haspopup="true"
        @keydown.arrow-down.prevent="open = true; $nextTick(() => $el.nextElementSibling?.querySelector('a')?.focus())"
    @endif
        class="flex items-center justify-between gap-1 px-3 py-2 font-medium text-white transition hover:text-gray-200 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-white {{ $isRoot ? '' : 'w-full' }}">
        <span>{{ $menu->title }}</span>
        @if ($hasChildren)
            <svg class="h-5 w-5 shrink-0 transition-transform {{ $isRoot ? '' : '-rotate-90' }}" fill="none"
                stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        @endif
    </a>

    @if ($hasChildren)
        <ul x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute z-50 min-w-56 rounded-lg border border-red-600 bg-red-700 py-2 shadow-xl {{ $isRoot ? 'left-0 top-full' : 'left-full top-0' }}">
            @foreach ($menu->childrenRecursive as $child)
                @include('partials.desktop-menu-item', [
                    'menu' => $child,
                    'isNested' => true,
                ])
            @endforeach
        </ul>
    @endif
</li>