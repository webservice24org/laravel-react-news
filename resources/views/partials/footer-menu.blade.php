
<div>

    <h3 class="mb-4 text-lg font-bold text-white">
        গুরুত্বপূর্ণ লিংক
    </h3>

    <ul class="space-y-2">

        @foreach($pages as $page)

            <li>

                <a
                    href="{{ route('page.show',$page->slug) }}"
                    class="text-gray-300 hover:text-white transition">

                    {{ $page->title }}

                </a>

            </li>

        @endforeach

    </ul>

</div>