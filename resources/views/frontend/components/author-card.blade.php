@props([
    'author',
    'showArticles' => true,
    'showBio' => true,
    'cardClass' => 'rounded-xl border bg-white p-4 shadow-sm'
])

<div class="{{ $cardClass }}">

    <div class="flex items-center gap-4">

        <img
            src="{{ profile_photo($author->profile?->profile_photo) }}"
            class="h-16 w-16 rounded-full object-cover"
            alt="{{ $author->name }}"
        >

        <div>

            <h3 class="flex items-center gap-2 text-lg font-bold">

                <a
                    href="{{ route('author.show',$author) }}"
                    class="hover:text-red-600 transition"
                >
                    {{ $author->name }}
                </a>

                @include('frontend.components.verified-badge',[
                    'show'=>$author->is_verified
                ])

            </h3>

            @if($author->profile?->designation)

                <p class="text-sm text-gray-500">

                    {{ $author->profile->designation }}

                </p>

            @endif

            @if($showArticles)

                <p class="mt-1 text-sm text-gray-600">

                    {{ bangla_number($author->news_posts_count?? 0) }}
                    টি সংবাদ

                </p>

            @endif

        </div>

    </div>

    @if ($showBio)
        @if($author->profile?->about)

            <p class="mt-4 text-sm leading-7 text-gray-600">

                {{ $author->profile?->about }}

            </p>

        @endif
    @endif

    

</div>