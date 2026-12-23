<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

class Theme4Link extends Theme4Item
{
    use BelongsToSchool;

    public const GROUPS = [
        'ticker' => 'Scrolling news',
        'important' => 'Important links',
        'official' => 'Official links',
        'sidebar' => 'Sidebar quick links',
        'students_corner' => 'বক্স ১: শিক্ষার্থী ও অভিভাবকদের কর্ণার',
        'logins' => 'বক্স ২: শিক্ষক ও স্টাফদের কর্ণার',
        'services' => 'বক্স ৩: সকল ডাউনলোড',
        'corner1' => 'বক্স ৪: একাডেমিক তথ্য',
        'footer_menu_1' => 'ফুটার মেনু ১',
        'footer_menu_2' => 'ফুটার মেনু ২',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('kind', fn ($query) => $query->where('kind', 'link'));
        static::creating(function (self $item) {
            $item->kind = 'link';
        });
    }
}
