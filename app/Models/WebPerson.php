<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;

class WebPerson extends Model
{
    use BelongsToSchool;

    protected $table = 'web_people';

    protected $guarded = [];

    /** Group key => [Bangla page title, public URL slug]. */
    public const GROUPS = [
        'governing' => ['গভর্নিং বডি', 'governing-body'],
        'management' => ['পরিচালনা পরিষদ', 'management-committee'],
        'former_headmaster' => ['প্রাক্তন প্রধান শিক্ষক বৃন্দ', 'former-headmaster'],
        'former_president' => ['প্রাক্তন সভাপতিবৃন্দ', 'former-president'],
        'donor' => ['দাতা', 'donor'],
        'harassment' => ['যৌন হয়রানি প্রতিরোধ কমিটি', 'harassment-committee'],
        'cabinet' => ['স্টুডেন্ট কেবিনেট', 'student-cabinet'],
        'scholar' => ['কৃতি ছাত্রছাত্রী বৃন্দ', 'scholar-students'],
    ];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public static function groupForSlug(string $slug): ?string
    {
        foreach (self::GROUPS as $key => [, $groupSlug]) {
            if ($groupSlug === $slug) {
                return $key;
            }
        }

        return null;
    }
}
