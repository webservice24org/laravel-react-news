@props([
    'show' => false,
])

@if($show)

<span
    title="Verified Author"
    class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-600 text-white"
>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        class="h-3 w-3"
        fill="none"
        viewBox="0 0 24 24"
        stroke="currentColor"
        stroke-width="3"
    >
        <path
            stroke-linecap="round"
            stroke-linejoin="round"
            d="M5 13l4 4L19 7"
        />
    </svg>
</span>

@endif