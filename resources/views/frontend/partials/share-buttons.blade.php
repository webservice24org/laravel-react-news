@php
    $url = urlencode(request()->url());
    $title = urlencode($news->news_title);
@endphp

<div class="flex flex-wrap items-center gap-2 sm:justify-end" aria-label="শেয়ার করুন">

    <span class="hidden mr-1 text-sm font-medium text-gray-700">
        শেয়ার করুন:
    </span>

    {{-- Native Share --}}
    <button type="button" onclick="shareNews()"
        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-900 transition hover:bg-gray-200"
        title="Share" aria-label="Share">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor"
            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="18" cy="5" r="3" />
            <circle cx="6" cy="12" r="3" />
            <circle cx="18" cy="19" r="3" />
            <path d="m8.7 10.7 6.6-4.4M8.7 13.3l6.6 4.4" />
        </svg>
    </button>


    {{-- Facebook --}}
    <a href="https://www.facebook.com/sharer/sharer.php?u={{ $url }}" target="_blank" rel="noopener noreferrer"
        onclick="popup(this.href);return false;"
        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-900 transition hover:bg-gray-200"
        title="Facebook" aria-label="Share on Facebook">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor"
            aria-hidden="true">
            <path d="M13.5 21v-8.2h2.8l.4-3.2h-3.2v-2
                c0-.9.3-1.5 1.6-1.5h1.7V3.2c-.3 0-1.4-.2-2.6-.2
                -2.6 0-4.4 1.6-4.4 4.5v2.1H7v3.2h2.8V21z" />
        </svg>
    </a>


    {{-- WhatsApp --}}
    <a href="https://wa.me/?text={{ $title }}%20{{ $url }}" target="_blank" rel="noopener noreferrer"
        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-900 transition hover:bg-gray-200"
        title="WhatsApp" aria-label="Share on WhatsApp">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor"
            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20.5 11.8a8.5 8.5 0 0 1-12.6 7.4L3 20.5l1.3-4.7
                A8.5 8.5 0 1 1 20.5 11.8Z" />
            <path d="M8.5 8.5c.3-.7.6-.7 1-.7h.5l1.2 2.5-.9 1
                c.7 1.4 1.7 2.4 3.1 3l.9-.9 2.5 1.2v.5
                c0 .4 0 .7-.7 1-1 .4-2.5.1-4.4-1
                -1.9-1.1-3.2-2.4-4-4.1-.8-1.7-.5-2.5-.2-2.5Z" />
        </svg>
    </a>


    {{-- X (Twitter) --}}
    <a href="https://twitter.com/intent/tweet?url={{ $url }}&text={{ $title }}" target="_blank"
        rel="noopener noreferrer" onclick="popup(this.href);return false;"
        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-900 transition hover:bg-gray-200"
        title="X" aria-label="Share on X">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor"
            aria-hidden="true">
            <path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3l-5-7.1
                L5.7 22H2.5l7.3-8.4L1.9 2h6.4l4.5 6.6L18.9 2Zm-1.1
                18h1.7L7.3 3.9H5.5L17.8 20Z" />
        </svg>
    </a>


    {{-- Copy Link --}}
    <button type="button" onclick="copyLink()"
        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-900 transition hover:bg-gray-200"
        title="Copy link" aria-label="Copy link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor"
            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10 13a5 5 0 0 0 7.1 0l3-3a5 5 0 0 0-7.1-7.1l-1.7 1.7" />
            <path d="M14 11a5 5 0 0 0-7.1 0l-3 3a5 5 0 0 0 7.1 7.1l1.7-1.7" />
        </svg>
    </button>


    {{-- Print --}}
    <button type="button" onclick="window.print()"
        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-900 transition hover:bg-gray-200"
        title="Print" aria-label="Print">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor"
            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 9V3h12v6" />
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
            <path d="M6 14h12v7H6z" />
            <path d="M18 12h.01" />
        </svg>
    </button>

</div>


{{-- Share Functions --}}
<script>
    function popup(url) {
        window.open(
            url,
            "_blank",
            "width=650,height=550"
        );
    }


    async function copyLink() {
        try {
            await navigator.clipboard.writeText(window.location.href);
            alert("লিংক কপি হয়েছে");
        } catch (error) {
            alert("কপি করা যায়নি");
        }
    }


    async function shareNews() {
        if (navigator.share) {
            try {
                await navigator.share({
                    title: @json($news->news_title),
                    text: @json($news->news_title),
                    url: window.location.href
                });
            } catch (error) {
                // User cancelled sharing.
            }
        } else {
            copyLink();
        }
    }
</script>