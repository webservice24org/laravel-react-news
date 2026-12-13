<?php

use App\Helpers\DateHelper;
use Illuminate\Support\Str;

if (! function_exists('news_thumbnail')) {

    /**
     * Return news thumbnail URL.
     */
    function news_thumbnail(?string $path): string
    {
        return filled($path)
            ? asset('storage/'.ltrim($path, '/'))
            : asset('images/fallback-news.jpg');
    }
}

if (! function_exists('profile_photo')) {

    /**
     * Return news thumbnail URL.
     */
    function profile_photo(?string $path): string
    {
        return filled($path)
            ? asset('storage/'.ltrim($path, '/'))
            : asset('images/fallback-profile.jpg');
    }
}

if (! function_exists('excerpt')) {

    /**
     * Strip HTML and create excerpt.
     */
    function excerpt(?string $text, int $words = 20): string
    {
        return Str::words(
            strip_tags($text ?? ''),
            $words
        );
    }
}

if (! function_exists('bangla_date')) {

    function bangla_date($date)
    {
        return DateHelper::formatDateTime($date);
    }
}

if (! function_exists('format_date')) {

    function format_date($date, string $locale = 'bn')
    {
        return DateHelper::formatDate($date, $locale);
    }
}

if (! function_exists('format_datetime')) {

    function format_datetime($date, string $locale = 'bn')
    {
        return DateHelper::formatDateTime($date, $locale);
    }
}

if (! function_exists('format_time')) {

    function format_time($date, string $locale = 'bn')
    {
        return DateHelper::formatTime($date, $locale);
    }
}

if (! function_exists('bn')) {

    function bn($value): string
    {
        return DateHelper::bn($value);
    }

}

if (! function_exists('bangla_number')) {

    function bangla_number($number): string
    {
        return bn(number_format($number));
    }

}
