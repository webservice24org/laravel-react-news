import Swiper from 'swiper';
import { Navigation, Pagination, Autoplay } from 'swiper/modules';

// Import Swiper styles
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

const initializeVideoSliders = () => {
    document.querySelectorAll(".homepage-video-slider").forEach((slider) => {
        new Swiper(slider, {
            modules: [Navigation, Pagination, Autoplay],
            slidesPerView: 1,
            spaceBetween: 20,
            loop: true,
            speed: 700,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
            },
            navigation: {
                nextEl: slider.parentElement.querySelector(".js-next-btn"),
                prevEl: slider.parentElement.querySelector(".js-prev-btn"),
            },
            pagination: {
                el: slider.parentElement.querySelector(".js-pagination"),
                clickable: true,
                bulletClass: "inline-block h-3 w-3 rounded-full bg-gray-300 transition-all cursor-pointer",
                bulletActiveClass: "!w-8 !bg-indigo-600",
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                },
                1024: {
                    slidesPerView: 3,
                },
            },
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeVideoSliders, { once: true });
} else {
    initializeVideoSliders();
}
