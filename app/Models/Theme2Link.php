<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

class Theme2Link extends Theme2Item
{
    use BelongsToSchool;

    public const GROUPS = [
        'ticker' => 'Scrolling news',
        'important' => 'Important links',
        'students_corner' => 'বক্স ১: শিক্ষার্থী ও অভিভাবকদের কর্ণার',
        'logins' => 'বক্স ২: শিক্ষক ও স্টাফদের কর্ণার',
        'services' => 'বক্স ৩: সকল ডাউনলোড',
        'corner1' => 'বক্স ৪: একাডেমিক তথ্য',
        't2_laws' => 'বক্স ৫: আইন ও বিধি',
        't2_performance' => 'বক্স ৬: কর্মসম্পাদন ব্যবস্থাপনা',
        't2_portals' => 'বক্স ৭: বিভিন্ন বাতায়ন',
        't2_emergency' => 'বক্স ৮: জরূরি কল',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('kind', fn ($query) => $query->where('kind', 'link'));
        static::creating(function (self $item) {
            $item->kind = 'link';
        });
    }
}
