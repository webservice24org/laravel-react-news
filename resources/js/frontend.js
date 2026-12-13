if (document.querySelector('.homepage-video-slider')) {
    void import('./frontend/video-slider');
}

if (document.querySelector('.swiper:not(.homepage-video-slider)')) {
    void import('./frontend/swiper');
}

if (document.querySelector('[data-video-play]')) {
    void import('./frontend/video-modal');
}

if (document.querySelector('#news-comment-form')) {
    void import('./frontend/news-comments');
}
