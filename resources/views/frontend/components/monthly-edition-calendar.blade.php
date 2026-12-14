@php
    $calendarNow = now(config('app.timezone'));
    $calendarYear = (int) $calendarNow->format('Y');
    $calendarMonth = (int) $calendarNow->format('n') - 1;
    $calendarMonthNames = [
        'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন',
        'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর',
    ];
    $calendarMonthSlugs = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];
    $calendarBengaliDigits = ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'];
    $calendarCurrentLabel = $calendarMonthNames[$calendarMonth].'-'.strtr((string) $calendarYear, $calendarBengaliDigits);
@endphp

<aside
    id="monthlyEditionCalendar"
    class="monthly-edition-calendar"
    data-current-year="{{ $calendarYear }}"
    data-current-month="{{ $calendarMonth }}"
    aria-label="মাসিক সংবাদ সংস্করণ"
>
    <header class="monthly-edition-calendar__header">
        <div class="monthly-edition-calendar__heading">
            <span class="monthly-edition-calendar__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <rect x="3.5" y="5" width="17" height="16" rx="2.5"></rect>
                    <path d="M7.5 3v4M16.5 3v4M4 9.5h16M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01"></path>
                </svg>
            </span>
            <div>
                <h2>মাসিক বাজারজাতকরণ</h2>
                <p>{{ $calendarCurrentLabel }}</p>
            </div>
        </div>
        <p class="monthly-edition-calendar__hint">মাস নির্বাচন করে সেই মাসের সংবাদ দেখুন</p>
    </header>

    <div class="monthly-edition-calendar__body">
        <div class="monthly-edition-calendar__yearbar">
            <button type="button" data-year-step="-1" aria-label="আগের বছর দেখুন">
                <span aria-hidden="true">‹</span>
            </button>
            <span data-calendar-year aria-live="polite">{{ strtr((string) $calendarYear, $calendarBengaliDigits) }}</span>
            <button type="button" data-year-step="1" aria-label="পরের বছর দেখুন" disabled>
                <span aria-hidden="true">›</span>
            </button>
        </div>

        <div class="monthly-edition-calendar__months" data-calendar-months>
            @foreach($calendarMonthNames as $index => $monthName)
                @php
                    $isFutureMonth = $calendarYear === $calendarNow->year && $index > $calendarMonth;
                    $monthSlug = strtolower(
                        \Carbon\Carbon::createFromDate($calendarYear, $index + 1, 1, config('app.timezone'))->format('F-y')
                    );
                @endphp
                @if($isFutureMonth)
                    <button type="button" class="monthly-edition-calendar__month is-disabled" disabled aria-disabled="true">
                        {{ $monthName }}
                    </button>
                @else
                    <a
                        class="monthly-edition-calendar__month {{ $index === $calendarMonth ? 'is-current' : '' }}"
                        href="{{ route('monthly-news.show', $monthSlug) }}"
                        aria-label="{{ $monthName }} {{ $calendarYear }} এর সংবাদ দেখুন"
                        @if($index === $calendarMonth) aria-current="date" @endif
                    >
                        {{ $monthName }}
                    </a>
                @endif
            @endforeach
        </div>

        <div class="monthly-edition-calendar__footer">
            <span data-calendar-status>বর্তমান মাসটি লাল রঙে চিহ্নিত</span>
            <button type="button" data-calendar-reset>বর্তমান মাস</button>
        </div>
    </div>
</aside>

<style>
    .monthly-edition-calendar {
        overflow: hidden;
        border: 1px solid #e5e7eb;
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 10px 26px rgb(15 23 42 / 8%);
        color: #172033;
        font-family: inherit;
    }
    .monthly-edition-calendar__header {
        padding: 20px 18px 17px;
        background: linear-gradient(135deg, #b90016 0%, #ed1c24 58%, #ff5a36 100%);
        color: #fff;
    }
    .monthly-edition-calendar__heading {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .monthly-edition-calendar__icon {
        display: grid;
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        place-items: center;
        border: 1px solid rgb(255 255 255 / 35%);
        border-radius: 13px;
        background: rgb(255 255 255 / 15%);
    }
    .monthly-edition-calendar__icon svg {
        width: 23px;
        height: 23px;
        stroke: currentColor;
        stroke-linecap: round;
        stroke-linejoin: round;
        stroke-width: 1.7;
    }
    .monthly-edition-calendar__heading h2 {
        margin: 0;
        color: inherit;
        font-size: 18px;
        font-weight: 750;
        line-height: 1.35;
    }
    .monthly-edition-calendar__heading p {
        margin: 3px 0 0;
        color: rgb(255 255 255 / 92%);
        font-size: 14px;
        font-weight: 600;
    }
    .monthly-edition-calendar__hint {
        margin: 13px 0 0;
        color: rgb(255 255 255 / 88%);
        font-size: 12px;
        line-height: 1.5;
    }
    .monthly-edition-calendar__body {
        padding: 15px;
    }
    .monthly-edition-calendar__yearbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
        color: #202a3b;
        font-size: 16px;
        font-weight: 750;
    }
    .monthly-edition-calendar__yearbar button {
        display: grid;
        width: 34px;
        height: 34px;
        place-items: center;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #fff;
        color: #be123c;
        cursor: pointer;
        font-size: 26px;
        line-height: 1;
        transition: background .15s ease, border-color .15s ease;
    }
    .monthly-edition-calendar__yearbar button:hover:not(:disabled) {
        border-color: #fecdd3;
        background: #fff1f2;
    }
    .monthly-edition-calendar__yearbar button:disabled {
        color: #cbd5e1;
        cursor: not-allowed;
    }
    .monthly-edition-calendar__months {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .monthly-edition-calendar__month {
        display: flex;
        min-height: 42px;
        align-items: center;
        justify-content: center;
        padding: 7px 5px;
        border: 1px solid #e6eaf0;
        border-radius: 11px;
        background: #fff;
        color: #344054;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.25;
        text-align: center;
        text-decoration: none;
        transition: transform .15s ease, border-color .15s ease, background .15s ease, color .15s ease, box-shadow .15s ease;
    }
    a.monthly-edition-calendar__month:hover {
        transform: translateY(-1px);
        border-color: #fda4af;
        background: #fff7f7;
        color: #b90016;
        box-shadow: 0 3px 9px rgb(190 18 60 / 10%);
    }
    .monthly-edition-calendar__month.is-current {
        border-color: #c8102e;
        background: #c8102e;
        color: #fff;
        box-shadow: 0 4px 10px rgb(200 16 46 / 23%);
    }
    .monthly-edition-calendar__month.is-disabled {
        background: #f8fafc;
        color: #c0c6d0;
        cursor: not-allowed;
    }
    .monthly-edition-calendar__footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #eef0f3;
        color: #667085;
        font-size: 11px;
        line-height: 1.4;
    }
    .monthly-edition-calendar__footer button {
        flex: 0 0 auto;
        padding: 6px 9px;
        border: 0;
        border-radius: 8px;
        background: #fff1f2;
        color: #b90016;
        cursor: pointer;
        font: inherit;
        font-weight: 700;
    }
    .monthly-edition-calendar a:focus-visible,
    .monthly-edition-calendar button:focus-visible {
        outline: 3px solid #fbbf24;
        outline-offset: 2px;
    }
    @media (max-width: 640px) {
        .monthly-edition-calendar__header { padding: 17px 16px 14px; }
        .monthly-edition-calendar__body { padding: 13px; }
        .monthly-edition-calendar__month { min-height: 40px; font-size: 13px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .monthly-edition-calendar__month,
        .monthly-edition-calendar__yearbar button { transition: none; }
    }
</style>

<script>
(() => {
    const calendar = document.getElementById('monthlyEditionCalendar');
    if (!calendar) return;

    const currentYear = Number(calendar.dataset.currentYear);
    const currentMonth = Number(calendar.dataset.currentMonth);
    const monthNames = @json($calendarMonthNames, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    const monthSlugs = @json($calendarMonthSlugs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    const bengaliDigits = '০১২৩৪৫৬৭৮৯';
    const yearLabel = calendar.querySelector('[data-calendar-year]');
    const monthsContainer = calendar.querySelector('[data-calendar-months]');
    const previousButton = calendar.querySelector('[data-year-step="-1"]');
    const nextButton = calendar.querySelector('[data-year-step="1"]');
    const status = calendar.querySelector('[data-calendar-status]');
    const resetButton = calendar.querySelector('[data-calendar-reset]');
    const monthlyRoute = @json(route('monthly-news.show', ['monthYear' => '__MONTH__']), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    let viewedYear = currentYear;

    const bengaliYear = (year) => String(year).replace(/\d/g, (digit) => bengaliDigits[Number(digit)]);
    const monthUrl = (month, year) => monthlyRoute.replace('__MONTH__', monthSlugs[month] + '-' + String(year).slice(-2));

    const renderMonths = () => {
        yearLabel.textContent = bengaliYear(viewedYear);
        monthsContainer.replaceChildren();

        monthNames.forEach((name, index) => {
            const isFuture = viewedYear > currentYear || (viewedYear === currentYear && index > currentMonth);
            const isCurrent = viewedYear === currentYear && index === currentMonth;
            const item = isFuture ? document.createElement('button') : document.createElement('a');

            item.className = 'monthly-edition-calendar__month' + (isFuture ? ' is-disabled' : '') + (isCurrent ? ' is-current' : '');
            item.textContent = name;
            item.setAttribute('aria-label', name + ' ' + bengaliYear(viewedYear) + ' এর সংবাদ দেখুন');

            if (isFuture) {
                item.type = 'button';
                item.disabled = true;
                item.setAttribute('aria-disabled', 'true');
            } else {
                item.href = monthUrl(index, viewedYear);
                if (isCurrent) item.setAttribute('aria-current', 'date');
            }

            monthsContainer.append(item);
        });

        previousButton.disabled = viewedYear <= 1970;
        nextButton.disabled = viewedYear >= currentYear;
        status.textContent = viewedYear === currentYear
            ? 'বর্তমান মাসটি লাল রঙে চিহ্নিত'
            : bengaliYear(viewedYear) + ' সালের মাস নির্বাচন করুন';
    };

    calendar.querySelectorAll('[data-year-step]').forEach((button) => {
        button.addEventListener('click', () => {
            const nextYear = viewedYear + Number(button.dataset.yearStep);
            if (nextYear >= 1970 && nextYear <= currentYear) {
                viewedYear = nextYear;
                renderMonths();
            }
        });
    });

    resetButton.addEventListener('click', () => {
        viewedYear = currentYear;
        renderMonths();
    });

    renderMonths();
})();
</script>
