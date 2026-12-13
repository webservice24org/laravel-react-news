@extends('layouts.frontend')

@section('content')
    @php
        $wheelItems = [];
        $collectWheelItems = function (array $items) use (&$collectWheelItems, &$wheelItems): void {
            foreach ($items as $item) {
                if (count($wheelItems) >= 10) {
                    return;
                }
                if (!is_array($item)) {
                    continue;
                }
                if (is_string($item['title'] ?? null) && trim($item['title']) !== '' && is_string($item['url'] ?? null) && $item['url'] !== '') {
                    $wheelItems[] = [
                        'title' => $item['title'],
                        'subtitle' => 'এই বিভাগের খবর ও প্রতিবেদন দেখুন',
                        'url' => $item['url'],
                        'active' => (bool) ($item['active'] ?? false),
                    ];
                }
                if (is_array($item['children'] ?? null)) {
                    $collectWheelItems($item['children']);
                }
            }
        };
        $collectWheelItems(is_array($magazineNavigation ?? null) ? $magazineNavigation : []);
    @endphp

    @if($homepageSettings['show_advertisements'] ?? false)
        <section class="mx-auto mb-4 w-full max-w-7xl space-y-4 px-4"
            aria-label="ম্যাগাজিনের উপরের বিজ্ঞাপন" data-simple-magazine-top-advertisements>
            @if(isset($magazineTopBanners['magazine_top_one']))
                <div class="min-w-0 overflow-hidden rounded-lg border border-neutral-200 bg-white"
                    data-simple-magazine-ad-placement="magazine_top_one">
                    @include('frontend.components.magazine.top-banner', ['banner' => $magazineTopBanners['magazine_top_one'], 'eager' => true])
                </div>
            @endif
            @if(isset($magazineTopBanners['magazine_top_two']))
                <div class="min-w-0 overflow-hidden rounded-lg border border-neutral-200 bg-white"
                    data-simple-magazine-ad-placement="magazine_top_two">
                    @include('frontend.components.magazine.top-banner', ['banner' => $magazineTopBanners['magazine_top_two'], 'eager' => true])
                </div>
            @endif
        </section>
    @endif

    <section class="grid min-h-[58vh] min-w-0 grid-cols-1 items-stretch gap-4 lg:min-h-[70vh] lg:grid-cols-12 lg:gap-6"
        aria-label="সহজ ম্যাগাজিন হোমপেজ" data-simple-magazine-homepage>
        <aside class="flex min-w-0 lg:col-span-2">
            @if(($homepageSettings['show_category_navigation'] ?? false) && !empty($magazineNavigation))
                @include('partials.magazine.simple-navigation', ['items' => $magazineNavigation])
            @elseif($homepageSettings['show_category_navigation'] ?? false)
                <p class="w-full rounded-lg border border-neutral-200 bg-white p-3 text-sm text-neutral-600"
                    data-simple-magazine-navigation-empty>বিভাগের মেনু এখনো যোগ করা হয়নি।</p>
            @endif
        </aside>

        <div class="flex min-w-0 flex-col items-center justify-center gap-5 rounded-lg border border-neutral-200 bg-white px-2 py-8 sm:px-4 lg:col-span-7"
            data-simple-magazine-masthead>
            @if(count($wheelItems) > 0)
                <div id="simple-magazine-wheel-wrapper"
                    class="relative flex aspect-square w-full max-w-[360px] items-center justify-center sm:max-w-[540px] md:max-w-[640px]"
                    data-simple-magazine-wheel>
                    <div class="pointer-events-none absolute inset-[6%] rounded-full border-2 border-dashed border-slate-300"
                        aria-hidden="true"></div>
                    <div class="pointer-events-none absolute top-[2%] z-30 h-4 w-4 rotate-45 rounded-sm bg-red-700 shadow"
                        aria-hidden="true"></div>
                    <div id="simple-magazine-wheel"
                        class="absolute inset-0 rounded-full transition-transform duration-700 ease-out" role="group"
                        aria-label="বিভাগের বৃত্তাকার মেনু"></div>

                    <section id="simple-magazine-wheel-hub"
                        class="absolute z-20 flex aspect-square w-40 flex-col items-center justify-center rounded-full border-4 border-white bg-slate-300 p-4 text-center shadow-lg sm:w-56 sm:p-6 md:w-64"
                        aria-live="off" aria-atomic="true">
                        <span
                            class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-600 sm:text-xs">নির্বাচিত
                            বিভাগ</span>
                        <h1 id="simple-magazine-wheel-title"
                            class="break-words text-xl font-bold leading-tight text-slate-900 sm:text-3xl md:text-4xl">
                            {{ $wheelItems[0]['title'] }}</h1>
                        <p id="simple-magazine-wheel-subtitle"
                            class="mt-2 text-[10px] font-medium leading-snug text-slate-700 sm:text-sm">
                            {{ $wheelItems[0]['subtitle'] }}</p>
                        <a id="simple-magazine-wheel-link"
                            class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-red-700 px-3 py-1.5 text-[10px] font-semibold text-white shadow transition hover:bg-red-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 sm:mt-4 sm:px-4 sm:text-sm"
                            href="{{ $wheelItems[0]['url'] }}">
                            <span>বিস্তারিত দেখুন</span><span aria-hidden="true">→</span>
                        </a>
                    </section>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-2 shadow-sm sm:gap-3 sm:px-4"
                    aria-label="বৃত্তাকার মেনু নিয়ন্ত্রণ">
                    <button id="simple-magazine-prev" type="button"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-slate-700 transition hover:bg-red-700 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700"
                        aria-label="আগের বিভাগ" title="আগের বিভাগ">↶</button>
                    <button id="simple-magazine-auto" type="button"
                        class="inline-flex items-center gap-2 rounded-full bg-red-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-red-800 disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 sm:px-4 sm:text-sm"
                        aria-pressed="false">
                        <span id="simple-magazine-auto-icon" aria-hidden="true">▶</span><span id="simple-magazine-auto-text">অটো
                            ঘোরানো চালু করুন</span>
                    </button>
                    <button id="simple-magazine-next" type="button"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-slate-700 transition hover:bg-red-700 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700"
                        aria-label="পরের বিভাগ" title="পরের বিভাগ">↻</button>
                </div>
                <p class="sr-only" id="simple-magazine-wheel-help">বিভাগ নির্বাচন করতে একটি বোতাম চাপুন। আগের ও পরের বোতাম বা
                    স্বয়ংক্রিয় ঘোরানো ব্যবহার করুন।</p>
            @else
                <div
                    class="flex aspect-square w-full max-w-[22rem] items-center justify-center rounded-full bg-slate-300 p-6 text-center shadow-lg sm:max-w-[26rem] lg:max-w-[30rem]">
                    <h1 class="break-words text-3xl font-bold leading-tight text-slate-900 sm:text-4xl lg:text-5xl">চাকরির খবর
                    </h1>
                </div>
            @endif
        </div>

        <aside class="min-w-0 space-y-4 lg:col-span-3" aria-label="বিজ্ঞাপন" data-simple-magazine-advertisements>
            @if($homepageSettings['show_advertisements'] ?? false)
                @foreach(['magazine_right_one', 'magazine_right_two', 'magazine_right_three'] as $placement)
                    @if(isset($simpleMagazineRightBanners[$placement]))
                        <div class="min-w-0 overflow-hidden rounded-lg border border-neutral-200 bg-white"
                            data-simple-magazine-ad-placement="{{ $placement }}">
                            <p class="px-2 py-1 text-center text-xs text-neutral-600">বিজ্ঞাপন</p>
                            @include('frontend.components.magazine.top-banner', ['banner' => $simpleMagazineRightBanners[$placement]])
                        </div>
                    @endif
                @endforeach
            @endif
        </aside>
    </section>
@endsection

@if(count($wheelItems) > 0)
    @push('scripts')
        <script>
            (() => {
                const items = @js($wheelItems);
                const wrapper = document.getElementById('simple-magazine-wheel-wrapper');
                const wheel = document.getElementById('simple-magazine-wheel');
                const title = document.getElementById('simple-magazine-wheel-title');
                const subtitle = document.getElementById('simple-magazine-wheel-subtitle');
                const link = document.getElementById('simple-magazine-wheel-link');
                const hub = document.getElementById('simple-magazine-wheel-hub');
                const autoButton = document.getElementById('simple-magazine-auto');
                const autoIcon = document.getElementById('simple-magazine-auto-icon');
                const autoText = document.getElementById('simple-magazine-auto-text');
                const previousButton = document.getElementById('simple-magazine-prev');
                const nextButton = document.getElementById('simple-magazine-next');
                const stepAngle = 360 / items.length;
                const iconForTitle = (title) => {
                    const value = String(title).toLocaleLowerCase();
                    if (/(সোশ্যাল|সামাজিক|মিডিয়া|মিডিয়া|social|share)/.test(value)) return 'fa-share-nodes';
                    if (/(মার্কেটিং|marketing)/.test(value)) return 'fa-bullhorn';
                    if (/(সেলস|বিক্রয়|বিক্রয়|sales)/.test(value)) return 'fa-chart-line';
                    if (/(ব্র্যান্ড|branding|brand)/.test(value)) return 'fa-award';
                    if (/(সাপ্লাই|সরবরাহ|লজিস্টিক|supply|logistic)/.test(value)) return 'fa-truck-fast';
                    if (/(এইচআর|hrm|human|মানবসম্পদ|নিয়োগ|নিয়োগ)/.test(value)) return 'fa-users-gear';
                    if (/(সাক্ষাৎকার|interview)/.test(value)) return 'fa-microphone-lines';
                    if (/(উদ্যোক্তা|উন্নয়ন|উন্নয়ন|entrepreneur)/.test(value)) return 'fa-lightbulb';
                    if (/(ফিচার|feature|বিশেষ প্রতিবেদন)/.test(value)) return 'fa-newspaper';
                    if (/(প্রতিক্রিয়া|প্রতিক্রিয়া|মতামত|feedback)/.test(value)) return 'fa-comments';
                    return 'fa-folder-open';
                };
                const subtitleForTitle = (title) => {
                    const value = String(title).toLocaleLowerCase();
                    if (/(সোশ্যাল|সামাজিক|মিডিয়া|মিডিয়া|social|share)/.test(value)) return 'মার্কেটিং এর উপ-বিভাগ';
                    if (/(মার্কেটিং|marketing)/.test(value)) return 'ডিজিটাল ও প্রথাগত মার্কেটিং কৌশল';
                    if (/(সেলস|বিক্রয়|বিক্রয়|sales)/.test(value)) return 'বিক্রয় বৃদ্ধি ও কাস্টমার ম্যানেজমেন্ট';
                    if (/(ব্র্যান্ড|branding|brand)/.test(value)) return 'ব্র্যান্ড পরিচিতি ও ভ্যালু তৈরি';
                    if (/(সাপ্লাই|সরবরাহ|লজিস্টিক|supply|logistic)/.test(value)) return 'পণ্য সরবরাহ ও লজিস্টিকস';
                    if (/(এইচআর|hrm|human|মানবসম্পদ|নিয়োগ|নিয়োগ)/.test(value)) return 'মানবসম্পদ ব্যবস্থাপনা ও নিয়োগ';
                    if (/(সাক্ষাৎকার|interview)/.test(value)) return 'সফল উদ্যোক্তা ও কর্পোরেট ব্যক্তিত্ব';
                    if (/(উদ্যোক্তা|উন্নয়ন|উন্নয়ন|entrepreneur)/.test(value)) return 'নতুন ব্যবসা শুরু ও পরিচালনা';
                    if (/(ফিচার|feature|বিশেষ প্রতিবেদন)/.test(value)) return 'বিশেষ প্রতিবেদন ও বিশ্লেষণ';
                    if (/(প্রতিক্রিয়া|প্রতিক্রিয়া|মতামত|feedback)/.test(value)) return 'পাঠকদের মতামত ও প্রশ্নোত্তর';
                    return `${title} বিভাগের খবর ও প্রতিবেদন`;
                };
                const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
                let activeIndex = Math.max(0, items.findIndex((item) => item.active));
                let rotation = -activeIndex * stepAngle;
                let timer = null;
                let autoEnabled = !reducedMotion.matches && items.length > 1;
                let dragging = false;
                let startAngle = 0;
                let startRotation = 0;
                if (items.length < 2) {
                    autoButton.disabled = true;
                    previousButton.disabled = true;
                    nextButton.disabled = true;
                }

                const pointAngle = (event) => {
                    const rect = wheel.getBoundingClientRect();
                    return Math.atan2(event.clientY - (rect.top + rect.height / 2), event.clientX - (rect.left + rect.width / 2)) * (180 / Math.PI);
                };
                const renderHub = () => {
                    const item = items[activeIndex];
                    title.textContent = item.title;
                    subtitle.textContent = subtitleForTitle(item.title);
                    link.href = item.url;
                    hub.style.backgroundColor = '#cbd5e1';
                    wheel.querySelectorAll('[data-wheel-index]').forEach((node, index) => {
                        const active = index === activeIndex;
                        node.style.backgroundColor = active ? '#b91c1c' : '#ffffff';
                        node.style.borderColor = active ? '#b91c1c' : '#e2e8f0';
                        node.style.color = active ? '#ffffff' : '#1e293b';
                        node.setAttribute('aria-pressed', active ? 'true' : 'false');
                        node.style.boxShadow = active ? '0 0 0 5px rgba(185,28,28,.18), 0 8px 18px rgba(15,23,42,.16)' : '0 4px 12px rgba(15,23,42,.10)';
                        const icon = node.querySelector('i');
                        if (icon) icon.style.color = active ? '#facc15' : '#dc2626';
                    });
                };
                const applyRotation = () => {
                    wheel.style.transform = `rotate(${rotation}deg)`;
                    wheel.querySelectorAll('[data-wheel-index]').forEach((node, index) => {
                        node.style.transform = `translate(-50%,-50%) rotate(${-rotation}deg) scale(${index === activeIndex ? 1.08 : 1})`;
                    });
                };
                const renderWheel = () => {
                    wheel.replaceChildren();
                    const rect = wrapper.getBoundingClientRect();
                    const radius = Math.min(rect.width, rect.height) * 0.405;
                    const maxLabel = rect.width < 400 ? '86px' : rect.width < 560 ? '116px' : '150px';
                    items.forEach((item, index) => {
                        const angle = (index * stepAngle - 90) * (Math.PI / 180);
                        const node = document.createElement('button');
                        node.type = 'button';
                        node.dataset.wheelIndex = String(index);
                        node.setAttribute('aria-label', `বিভাগ ${index + 1}: ${item.title}`);
                        node.setAttribute('aria-describedby', 'simple-magazine-wheel-help');
                        node.setAttribute('aria-pressed', 'false');
                        node.style.left = `calc(50% + ${Math.cos(angle) * radius}px)`;
                        node.style.top = `calc(50% + ${Math.sin(angle) * radius}px)`;
                        node.style.maxWidth = maxLabel;
                        node.style.backgroundColor = '#ffffff';
                        node.style.borderColor = '#e2e8f0';
                        node.style.color = '#1e293b';
                        node.className = 'absolute z-10 flex -translate-x-1/2 -translate-y-1/2 items-center gap-1.5 rounded-full border px-2 py-1.5 text-center text-[10px] font-semibold leading-tight shadow-md transition-[transform,background-color,color,box-shadow] duration-300 hover:border-red-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 sm:gap-2 sm:px-3 sm:py-2 sm:text-xs';
                        const icon = document.createElement('i');
                        icon.className = `fa-solid ${iconForTitle(item.title)} shrink-0 text-xs sm:text-sm`;
                        icon.setAttribute('aria-hidden', 'true');
                        const label = document.createElement('span');
                        label.textContent = item.title;
                        label.className = 'min-w-0 break-words';
                        node.append(icon, label);
                        node.addEventListener('click', () => {
                            activeIndex = index;
                            const target = -index * stepAngle;
                            rotation += ((target - rotation + 180) % 360 + 360) % 360 - 180;
                            applyRotation();
                            renderHub();
                        });
                        wheel.appendChild(node);
                    });
                    applyRotation();
                    renderHub();
                };
                const stopAuto = () => {
                    if (timer !== null) {
                        window.clearInterval(timer);
                        timer = null;
                    }
                    hub.setAttribute('aria-live', 'polite');
                };
                const startAuto = () => {
                    stopAuto();
                    if (autoEnabled && items.length > 1) {
                        timer = window.setInterval(() => step(1), 2600);
                        hub.setAttribute('aria-live', 'off');
                    }
                };
                const syncAutoButton = () => {
                    autoButton.setAttribute('aria-pressed', autoEnabled ? 'true' : 'false');
                    autoIcon.textContent = autoEnabled ? 'Ⅱ' : '▶';
                    autoText.textContent = autoEnabled ? 'অটো ঘোরানো বন্ধ করুন' : 'অটো ঘোরানো চালু করুন';
                    autoButton.classList.toggle('bg-slate-700', !autoEnabled);
                    autoButton.classList.toggle('bg-red-700', autoEnabled);
                };
                function step(direction) {
                    activeIndex = (activeIndex - direction + items.length) % items.length;
                    rotation += direction * stepAngle;
                    applyRotation();
                    renderHub();
                }

                autoButton.addEventListener('click', () => {
                    autoEnabled = !autoEnabled;
                    if (autoEnabled) startAuto(); else stopAuto();
                    syncAutoButton();
                });
                previousButton.addEventListener('click', () => step(-1));
                nextButton.addEventListener('click', () => step(1));
                wrapper.addEventListener('mouseenter', () => { if (autoEnabled) stopAuto(); });
                wrapper.addEventListener('mouseleave', () => { if (autoEnabled && !dragging) startAuto(); });
                wrapper.addEventListener('focusin', () => { if (autoEnabled) stopAuto(); });
                wrapper.addEventListener('focusout', (event) => {
                    if (autoEnabled && !wrapper.contains(event.relatedTarget) && !dragging) startAuto();
                });
                wheel.addEventListener('pointerdown', (event) => {
                    if (event.target.closest('[data-wheel-index]')) return;
                    dragging = true;
                    stopAuto();
                    wheel.setPointerCapture(event.pointerId);
                    startAngle = pointAngle(event);
                    startRotation = rotation;
                    wheel.style.transition = 'none';
                });
                wheel.addEventListener('pointermove', (event) => {
                    if (!dragging) return;
                    rotation = startRotation + pointAngle(event) - startAngle;
                    applyRotation();
                });
                const finishDrag = () => {
                    if (!dragging) return;
                    dragging = false;
                    wheel.style.transition = '';
                    const normalized = ((-rotation % 360) + 360) % 360;
                    activeIndex = Math.round(normalized / stepAngle) % items.length;
                    rotation = -activeIndex * stepAngle;
                    applyRotation();
                    renderHub();
                    if (autoEnabled) startAuto();
                };
                wheel.addEventListener('pointerup', finishDrag);
                wheel.addEventListener('pointercancel', finishDrag);
                window.addEventListener('resize', renderWheel, { passive: true });
                reducedMotion.addEventListener?.('change', (event) => {
                    if (event.matches && autoEnabled) {
                        autoEnabled = false;
                        stopAuto();
                        syncAutoButton();
                    }
                });

                renderWheel();
                syncAutoButton();
                if (autoEnabled) startAuto();
            })();
        </script>
    @endpush
@endif