const initializeVideoModal = () => {
    const modal = document.getElementById("video-player-modal");

    if (!modal) return;

    const iframe = document.getElementById("video-player-frame");
    const video = document.getElementById("video-player-upload");
    const source = video?.querySelector("source");
    const embed = document.getElementById("video-player-embed");

    function resetPlayer() {
        if (iframe) {
            iframe.classList.add("hidden");
            iframe.src = "";
        }
        if (video) {
            video.classList.add("hidden");
            if (source) source.src = "";
            video.load();
        }
        if (embed) {
            embed.classList.add("hidden");
            embed.innerHTML = "";
        }
    }

    function closeModal() {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
        document.body.classList.remove("overflow-hidden");
        resetPlayer();
    }

    function openModal(button) {
        resetPlayer();

        const type = button.dataset.type?.trim();
        const url = button.dataset.url?.trim();

        if (!type || !url) return;

        /* YouTube */
        if (type === "youtube") {
            let id = "";
            try {
                const parsed = new URL(url);
                if (parsed.hostname.includes("youtu.be")) {
                    id = parsed.pathname.replace("/", "");
                } else {
                    id = parsed.searchParams.get("v") ?? "";
                }
            } catch {
                id = "";
            }

            if (!id) return;

            if (iframe) {
                iframe.src = `https://www.youtube.com/embed/${id}?autoplay=1&rel=0`;
                iframe.classList.remove("hidden");
            }
        }

        /* Uploaded Video */
        if (type === "upload") {
            if (video && source) {
                source.src = url;
                video.load();
                video.classList.remove("hidden");
                video.play();
            }
        }

        /* Embed */
        if (type === "embed") {
            if (embed) {
                embed.innerHTML = url;
                embed.classList.remove("hidden");
            }
        }

        modal.classList.remove("hidden");
        modal.classList.add("flex");
        document.body.classList.add("overflow-hidden");
    }

    /*
    |--------------------------------------------------------------------------
    | Event Delegation for Play Buttons (Fixes Swiper Loop issues)
    |--------------------------------------------------------------------------
    */
    document.addEventListener("click", (e) => {
        const playButton = e.target.closest("[data-video-play]");
        if (playButton) {
            e.preventDefault();
            e.stopPropagation();
            openModal(playButton);
        }
    });

    /* Close Modal Listeners */
    modal.querySelectorAll("[data-video-close]").forEach((button) => {
        button.addEventListener("click", closeModal);
    });

    /* ESC Key Listener */
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            closeModal();
        }
    });
};

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializeVideoModal, { once: true });
} else {
    initializeVideoModal();
}
