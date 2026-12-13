<div
    id="video-player-modal"
    class="fixed inset-0 z-9999 hidden items-center justify-center bg-black/80 p-4"
>
    {{-- Background Close --}}
    <div
        class="absolute inset-0"
        data-video-close
    ></div>

    {{-- Modal Content --}}
    <div class="relative w-full max-w-5xl rounded-xl bg-black shadow-2xl">
        {{-- Close Button --}}
        <button
            type="button"
            data-video-close
            class="absolute -right-3 -top-3 z-20 flex h-10 w-10 items-center justify-center rounded-full bg-white text-xl font-bold text-gray-700 shadow hover:bg-red-600 hover:text-white"
        >
            ×
        </button>

        {{-- Responsive Player --}}
        <div class="aspect-video">
            <iframe
                id="video-player-frame"
                class="hidden h-full w-full rounded-xl"
                src=""
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                allowfullscreen
            ></iframe>

            <video
                id="video-player-upload"
                class="hidden h-full w-full rounded-xl"
                controls
            >
                <source src="">
            </video>

            <div
                id="video-player-embed"
                class="hidden h-full w-full overflow-hidden rounded-xl"
            ></div>
        </div>
    </div>
</div>