<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class DocumentTemplate extends Model
{
    use BelongsToSchool;

    public const KINDS = [
        'testimonial' => 'Testimonial',
        'certificate' => 'Certificate',
        'id_card' => 'ID card',
        'admit_card' => 'Admit card',
        'transfer' => 'Transfer certificate',
    ];

    public const PLACEHOLDERS = [
        'school_name', 'school_address', 'name', 'name_bn', 'student_uid', 'roll_no', 'class', 'section',
        'session', 'father_name', 'mother_name', 'date_of_birth', 'admitted_on',
        'village', 'post_office', 'upazila', 'district', 'address', 'blood_group',
        'exam_name', 'exam_starts', 'exam_ends', 'seat', 'serial_no', 'gpa', 'today', 'date_d', 'date_m', 'date_y', 'year',
        'institute_name', 'institute_address', 'institute_email', 'institute_mobile_no', 'mobileno', 'print_date', 'register_no',
        'roll', 'birthday', 'admission_date', 'gender', 'category', 'result_status', 'student_photo',
        'logo', 'signature', 'qr_code', 'subject_list_table', 'email', 'present_address', 'permanent_address', 'religion', 'expiry_date',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'show_photo' => 'boolean',
            'show_qr' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function fileUrl(?string $file): ?string
    {
        if (! $file || ! Storage::disk('documents')->exists($file)) {
            return null;
        }

        $url = Storage::disk('documents')->url($file);
        $version = Storage::disk('documents')->lastModified($file);

        return $url.($version ? '?v='.$version : '');
    }

    public function backgroundUrl(): ?string
    {
        return $this->fileUrl($this->background);
    }

    public function logoUrl(): ?string
    {
        return $this->fileUrl($this->logo);
    }

    public function signatureUrl(): ?string
    {
        return $this->fileUrl($this->signature);
    }

    public function pageWidth(): int
    {
        if ($this->layout_width) {
            return (int) $this->layout_width;
        }

        return $this->page_layout === 'portrait' ? 210 : 297;
    }

    public function pageHeight(): int
    {
        if ($this->layout_height) {
            return (int) $this->layout_height;
        }

        return $this->page_layout === 'portrait' ? 297 : 210;
    }
}
