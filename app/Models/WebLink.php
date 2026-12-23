<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class WebLink extends Model
{
    use BelongsToSchool;

    protected $guarded = [];

    public const GROUPS = [
        'ticker' => 'Scrolling news (marquee)',
        'important' => 'Important links',
        'students_corner' => 'Students corner',
        'corner1' => 'Corner box 1 (home, below attendance)',
        'corner2' => 'Corner box 2 (home, below attendance)',
        'corner3' => 'Corner box 3 (home, below attendance)',
        'corner4' => 'Corner box 4 (home, below attendance)',
        'services' => 'Service boxes (with icon)',
        'logins' => 'Login boxes (with icon)',
        'more_links' => 'Footer: more links (logo)',
        'universities' => 'Footer: universities',
        'footer_menu_1' => 'Footer: menu column 1',
        'footer_menu_2' => 'Footer: menu column 2',
        'social' => 'Footer: social icons',
        't2_laws' => 'Theme 2: laws and rules',
        't2_performance' => 'Theme 2: performance',
        't2_portals' => 'Theme 2: portals',
        't2_emergency' => 'Theme 2: emergency calls',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'position' => 'integer'];
    }
}
