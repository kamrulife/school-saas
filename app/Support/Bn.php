<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Bangla number and date formatting for the public website. */
class Bn
{
    private const DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    private const MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

    private const MONTHS_SHORT = ['জানু', 'ফেব্রু', 'মার্চ', 'এপ্রি', 'মে', 'জুন', 'জুলা', 'আগ', 'সেপ্টে', 'অক্টো', 'নভে', 'ডিসে'];

    public static function digits(mixed $value): string
    {
        return strtr((string) $value, array_combine(range(0, 9), self::DIGITS));
    }

    public static function month(CarbonInterface|string|null $date, bool $short = false): string
    {
        $date = self::date($date);

        return $date ? ($short ? self::MONTHS_SHORT : self::MONTHS)[$date->month - 1] : '';
    }

    public static function date(CarbonInterface|string|null $date): ?CarbonInterface
    {
        if (! $date) {
            return null;
        }

        return $date instanceof CarbonInterface ? $date : Carbon::parse($date);
    }

    /** e.g. ১৯ সেপ্টেম্বর ২০২৫ */
    public static function longDate(CarbonInterface|string|null $date): string
    {
        $date = self::date($date);

        return $date ? self::digits($date->day).' '.self::month($date).' '.self::digits($date->year) : '';
    }
}
