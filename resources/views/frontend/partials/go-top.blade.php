<button
    x-data="{ show: false }"
    x-init="
        window.addEventListener('scroll', () => {
            show = window.scrollY > 300;
        });
    "
    x-show="show"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-y-5"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-5"
    @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
    aria-label="Go to top"
    title="Back to Top"
    class="group fixed bottom-6 right-6 z-50
           flex h-13 w-13 items-center justify-center
           rounded-full
           bg-linear-to-r from-red-600 to-red-700
           text-white
           shadow-2xl
           transition-all duration-300
           hover:-translate-y-1 hover:scale-110
           hover:shadow-red-500/40
           active:scale-95"
    style="display:none;"
>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        class="h-5 w-5 animate-pulse"
        fill="none"
        viewBox="0 0 24 24"
        stroke="currentColor"
        stroke-width="2"
    >
        <path
            stroke-linecap="round"
            stroke-linejoin="round"
            d="M5 15l7-7 7 7"
        />
    </svg>
</button>