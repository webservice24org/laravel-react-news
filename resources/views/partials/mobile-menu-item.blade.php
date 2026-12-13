<li x-data="{open:false}">

    <div class="flex items-center justify-between">

        <a
            href="{{ $menu->url ?: '#' }}"
            class="block py-2 font-medium text-white hover:text-gray-300 transition">

            {{ $menu->title }}

        </a>

        @if($menu->childrenRecursive->count())

            <button
                @click="open=!open"
                class="p-2 text-white">

                +

            </button>

        @endif

    </div>

    @if($menu->childrenRecursive->count())

        <ul
            x-show="open"
            x-transition
            class="pl-4 border-l">

            @foreach($menu->childrenRecursive as $child)

                @include('partials.mobile-menu-item',[
                    'menu'=>$child
                ])

            @endforeach

        </ul>

    @endif

</li>