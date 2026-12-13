@if(isset($newsItems) && $newsItems->isNotEmpty())
    <section class="max-w-7xl latest-news-ticker-wrap" aria-label="Latest News">
        <div class="latest-news-ticker">
            <div class="latest-news-ticker__label">
                <span class="latest-news-ticker__label-dot" aria-hidden="true"></span>
                <span>Latest</span>
            </div>

            <div class="latest-news-ticker__viewport">
                <div class="latest-news-ticker__track">
                    {{-- First copy --}}
                    <div class="latest-news-ticker__group">
                        @foreach($newsItems as $news)
                            <a class="latest-news-ticker__item" href="{{ route('news.show', $news->slug) }}">
                                <span>{{ $news->news_title }}</span>
                                <span class="latest-news-ticker__separator" aria-hidden="true"></span>
                            </a>
                        @endforeach
                    </div>

                    {{-- Duplicate copy keeps the ticker moving seamlessly. --}}
                    <div class="latest-news-ticker__group" aria-hidden="true">
                        @foreach($newsItems as $news)
                            <a class="latest-news-ticker__item" href="{{ route('news.show', $news->slug) }}" tabindex="-1">
                                <span>{{ $news->news_title }}</span>
                                <span class="latest-news-ticker__separator"></span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <style>
        .latest-news-ticker-wrap {
            width: min(97%, 1560px);
            margin: 10px auto 10px;
        }

        .latest-news-ticker {
            display: flex;
            width: 100%;
            height: 50px;
            overflow: hidden;
            border: 1px solid #c90000;
            border-radius: 5px;
            background: #fff;
        }

        .latest-news-ticker__label {
            position: relative;
            z-index: 1;
            display: flex;
            flex: 0 0 112px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 12px;
            background: #bf0000;
            color: #fff;
            font-size: 18px;
            font-weight: 700;
            white-space: nowrap;
        }

        .latest-news-ticker__label-dot {
            width: 9px;
            height: 9px;
            flex: 0 0 9px;
            border-radius: 50%;
            background: #fff;
        }

        .latest-news-ticker__viewport {
            min-width: 0;
            flex: 1 1 auto;
            display: flex;
            align-items: center;
            overflow: hidden;
        }

        .latest-news-ticker__track {
            display: flex;
            width: max-content;
            flex: 0 0 auto;
            align-items: center;
            animation: latest-news-ticker-scroll 58s linear infinite;
            will-change: transform;
        }

        .latest-news-ticker__group {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
        }

        .latest-news-ticker__item {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 20px;
            padding: 0 18px;
            color: #344054;
            font-size: 17px;
            line-height: 1.4;
            text-decoration: none;
            white-space: nowrap;
            transition: color .2s ease;
        }

        .latest-news-ticker__item:hover {
            color: #bf0000;
        }

        .latest-news-ticker__separator {
            display: inline-block;
            width: 6px;
            height: 6px;
            flex: 0 0 6px;
            background: #d64040;
            transform: rotate(45deg);
        }

        .latest-news-ticker:hover .latest-news-ticker__track,
        .latest-news-ticker:focus-within .latest-news-ticker__track {
            animation-play-state: paused;
        }

        .latest-news-ticker__item:focus-visible {
            outline: 2px solid #bf0000;
            outline-offset: -3px;
            border-radius: 3px;
        }

        @keyframes latest-news-ticker-scroll {
            from {
                transform: translateX(0);
            }

            to {
                transform: translateX(-50%);
            }
        }

        @media (max-width: 767.98px) {
            .latest-news-ticker-wrap {
                width: calc(100% - 24px);
                margin: 18px auto 20px;
            }

            .latest-news-ticker {
                height: 44px;
            }

            .latest-news-ticker__label {
                flex-basis: 94px;
                gap: 7px;
                padding: 0 8px;
                font-size: 15px;
            }

            .latest-news-ticker__label-dot {
                width: 7px;
                height: 7px;
                flex-basis: 7px;
            }

            .latest-news-ticker__item {
                gap: 15px;
                padding: 0 13px;
                font-size: 14px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .latest-news-ticker__track {
                animation: none;
            }
        }
    </style>
@endif