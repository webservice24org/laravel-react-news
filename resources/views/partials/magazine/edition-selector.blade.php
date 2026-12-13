@php
    $years = collect($links)->groupBy('year')->sortKeysDesc();
    $selectedYear = is_string($selectedKey) ? (int) substr($selectedKey, strpos($selectedKey, '-') + 1, 4) : null;
    $months = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
@endphp
<nav class="min-w-0 space-y-3 rounded-lg border bg-white p-4" aria-label="ম্যাগাজিন সংস্করণ নির্বাচন" data-magazine-edition-selector>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-bold text-red-700">ম্যাগাজিন সংস্করণ নির্বাচন</h2>
        <a class="text-sm underline focus-visible:outline" href="{{ route('home') }}">বর্তমান প্রচ্ছদ</a>
    </div>
    <p class="text-xs text-neutral-600">সাম্প্রতিক প্রকাশিত সাপ্তাহিক ও মাসিক সংস্করণ</p>
    @foreach($years as $year => $issues)
        <details class="rounded border p-2" @if((int) $year === $selectedYear || ($selectedYear === null && $loop->first)) open @endif>
            <summary class="cursor-pointer p-2 font-semibold">{{ $year }}</summary>
            @foreach(['weekly' => 'সাপ্তাহিক', 'monthly' => 'মাসিক'] as $type => $label)
                @php($items = $issues->where('type', $type))
                @if($items->isNotEmpty())
                    <h3 class="mt-2 text-sm font-semibold">{{ $label }}</h3>
                    <ul class="grid min-w-0 grid-cols-1 gap-1 sm:grid-cols-2">
                        @foreach($items as $issue)
                            <li class="min-w-0">
                                <a href="{{ route('magazine.editions.show', ['editionKey' => $issue['key']]) }}" @if($issue['key'] === $selectedKey) aria-current="page" @endif class="block break-words rounded p-2 text-sm focus-visible:outline {{ $issue['key'] === $selectedKey ? 'bg-red-50 font-bold text-red-700' : 'hover:bg-neutral-100' }}">
                                    {{ $type === 'weekly' ? $issue['number'].'তম সপ্তাহ' : $months[$issue['number']] }}
                                    <span class="block text-xs">{{ $issue['start'] }} – {{ $issue['end'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endforeach
        </details>
    @endforeach
</nav>
