<div class="grid md:grid-cols-3 gap-6">

    @foreach($news as $item)

        <div class="space-y-3 group">

            <a href="{{ route('news.show',$item->slug) }}">

                <img
                    src="{{ news_thumbnail($item->news_thumbnail) }}"
                    alt="{{ $item->news_title }}"
                    loading="lazy"
                    decoding="async"
                    class="w-full h-40 object-cover rounded-md"
                >

            </a>

            <a href="{{ route('news.show',$item->slug) }}">

                <h3 class="font-semibold mt-1 text-md line-clamp-2 hover:text-red-600 transition">

                    {{ $item->news_title }}

                </h3>

            </a>

        </div>

    @endforeach

</div>