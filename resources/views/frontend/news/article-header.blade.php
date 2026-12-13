@if($news->top_title)

<p class="mb-3 text-sm font-bold uppercase tracking-wider text-red-600">

    {{ $news->top_title }}

</p>

@endif


<h1 class="text-2xl md:text-3xl font-extrabold leading-tight text-gray-900">

    {{ $news->news_title }}

</h1>


@if($news->hanger_title)

<p class="mt-5 border-l-4 border-red-600 pl-4 text-lg md:text-xl italic text-gray-600 leading-8">

    {{ $news->hanger_title }}

</p>

@endif