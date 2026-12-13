@props([

    'title' => 'কোন সংবাদ পাওয়া যায়নি',

    'message' => 'দুঃখিত, এই বিভাগে এখনো কোনো সংবাদ প্রকাশিত হয়নি।',

])

<div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 py-16 text-center">

    <svg
        class="mx-auto h-14 w-14 text-gray-400"
        fill="none"
        stroke="currentColor"
        stroke-width="1.5"
        viewBox="0 0 24 24">

        <path
            stroke-linecap="round"
            stroke-linejoin="round"
            d="M19.5 14.25v-8.25A2.25 2.25 0 0017.25 3.75H6.75A2.25 2.25 0 004.5 6v12A2.25 2.25 0 006.75 20.25H12" />

        <path
            stroke-linecap="round"
            stroke-linejoin="round"
            d="M16.5 18.75h6m-3-3v6"/>

    </svg>

    <h3 class="mt-5 text-xl font-bold text-gray-700">

        {{ $title }}

    </h3>

    <p class="mt-2 text-gray-500">

        {{ $message }}

    </p>

</div>