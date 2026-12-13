<div class="bg-white shadow-sm overflow-hidden">

    <div class="px-5 py-4 border-b">

        <h2 class="text-xl font-bold">

            {{ $frontendSettings->sub_lead_title ?? 'Sub Lead News' }}

        </h2>

    </div>

    <div>

        @foreach($news as $item)

        <div class="group flex gap-4 p-4 hover:bg-gray-50 transition @if(!$loop->last) border-b @endif">

            <a
                href="{{ route('news.show',$item->slug) }}"
                class="shrink-0"
            >

                <div class="w-24 h-24 rounded-lg overflow-hidden">

                    
                    <img src="{{ news_thumbnail($item->news_thumbnail) }}" alt="{{ $item->news_title }}" class="w-full h-full object-cover transition-transform duration-300">

                </div>

            </a>

            <div class="flex-1">

                <a href="{{ route('news.show',$item->slug) }}">

                    <h3 class="font-semibold text-md text-gray-900 line-clamp-3 leading-6 group-hover:text-red-600 transition">

                        {{ $item->news_title }}

                    </h3>

                </a>

            </div>

        </div>

        @endforeach

    </div>

</div>