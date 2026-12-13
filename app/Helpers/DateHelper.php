<?php

namespace App\Helpers;

use App\Models\FrontendSetting;
use Carbon\Carbon;

class DateHelper
{
    /**
     * Full DateTime
     *
     * Example:
     * BN: ২৩ জুন (সোমবার), ২০২৬, ১০:৩০ (পূর্বাহ্ণ)
     * EN: 23 June 2026, 10:30 AM
     */
    public static function formatDateTime($date, string $locale = 'bn'): string
    {
        if (! $date) {
            return '';
        }

        $date = Carbon::parse($date);

        if ($locale === 'en') {
            return $date->format('d F Y, h:i A');
        }

        $weekdays = [
            'রবিবার',
            'সোমবার',
            'মঙ্গলবার',
            'বুধবার',
            'বৃহস্পতিবার',
            'শুক্রবার',
            'শনিবার',
        ];

        $months = [
            1 => 'জানুয়ারি',
            2 => 'ফেব্রুয়ারি',
            3 => 'মার্চ',
            4 => 'এপ্রিল',
            5 => 'মে',
            6 => 'জুন',
            7 => 'জুলাই',
            8 => 'আগস্ট',
            9 => 'সেপ্টেম্বর',
            10 => 'অক্টোবর',
            11 => 'নভেম্বর',
            12 => 'ডিসেম্বর',
        ];

        $period = $date->hour >= 12
            ? 'অপরাহ্ণ'
            : 'পূর্বাহ্ণ';

        return sprintf(
            '%s %s (%s), %s, %s:%s (%s)',
            self::bn($date->day),
            $months[$date->month],
            $weekdays[$date->dayOfWeek],
            self::bn($date->year),
            self::bn($date->format('g')),
            self::bn($date->format('i')),
            $period
        );
    }

    /**
     * Date Only
     *
     * BN: ২৩ জুন ২০২৬
     * EN: 23 June 2026
     */
    public static function formatDate($date, string $locale = 'bn'): string
    {
        if (! $date) {
            return '';
        }

        $date = Carbon::parse($date);

        if ($locale === 'en') {
            return $date->format('d F Y');
        }

        $months = [
            1 => 'জানুয়ারি',
            2 => 'ফেব্রুয়ারি',
            3 => 'মার্চ',
            4 => 'এপ্রিল',
            5 => 'মে',
            6 => 'জুন',
            7 => 'জুলাই',
            8 => 'আগস্ট',
            9 => 'সেপ্টেম্বর',
            10 => 'অক্টোবর',
            11 => 'নভেম্বর',
            12 => 'ডিসেম্বর',
        ];

        return sprintf(
            '%s %s %s',
            self::bn($date->day),
            $months[$date->month],
            self::bn($date->year)
        );
    }

    /**
     * Time Only
     *
     * BN: ১০:৩০ (পূর্বাহ্ণ)
     * EN: 10:30 AM
     */
    public static function formatTime($date, string $locale = 'bn'): string
    {
        if (! $date) {
            return '';
        }

        $date = Carbon::parse($date);

        if ($locale === 'en') {
            return $date->format('h:i A');
        }

        $period = $date->hour >= 12
            ? 'অপরাহ্ণ'
            : 'পূর্বাহ্ণ';

        return sprintf(
            '%s:%s (%s)',
            self::bn($date->format('g')),
            self::bn($date->format('i')),
            $period
        );
    }

    /**
     * Current frontend language
     */
    protected static function locale(): string
    {
        return FrontendSetting::query()->value('date_language') ?? 'bn';
    }

    /**
     * Auto Display Date
     */
    public static function displayDate($date): string
    {
        return self::formatDate(
            $date,
            self::locale()
        );
    }

    /**
     * Auto Display DateTime
     */
    public static function displayDateTime($date): string
    {
        return self::formatDateTime(
            $date,
            self::locale()
        );
    }

    /**
     * Auto Display Time
     */
    public static function displayTime($date): string
    {
        return self::formatTime(
            $date,
            self::locale()
        );
    }

    /**
     * Convert English digits to Bangla digits
     */
    public static function bn($value): string
    {
        return strtr((string) $value, [
            '0' => '০',
            '1' => '১',
            '2' => '২',
            '3' => '৩',
            '4' => '৪',
            '5' => '৫',
            '6' => '৬',
            '7' => '৭',
            '8' => '৮',
            '9' => '৯',
        ]);
    }
}
