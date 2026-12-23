<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    use BelongsToBranch, BelongsToSchool;

    public const GENDERS = ['male', 'female', 'other'];

    public const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public const STATUSES = ['active', 'inactive', 'transferred', 'passed_out'];

    /** Everything an admin may edit (photo is handled separately). */
    public const FIELDS = [
        'name', 'name_bn', 'gender', 'date_of_birth', 'blood_group', 'religion', 'birth_certificate_no',
        'phone', 'email', 'present_address', 'village', 'post_office', 'upazila', 'district', 'permanent_address', 'medical_notes',
        'father_name', 'father_nid', 'father_phone', 'father_occupation',
        'mother_name', 'mother_nid', 'mother_phone', 'mother_occupation',
        'guardian_name', 'guardian_relation', 'guardian_phone',
        'emergency_name', 'emergency_relation', 'emergency_phone',
        'previous_school', 'previous_class', 'previous_year', 'previous_result', 'previous_tc_no', 'previous_notes',
        'academic_session_id', 'school_class_id', 'section_id', 'shift_id', 'group_id', 'roll_no', 'admitted_on', 'card_expires_on', 'status',
        'zk_user_id',
    ];

    protected $fillable = [...self::FIELDS, 'photo', 'father_photo', 'mother_photo', 'student_uid', 'user_id', 'parent_user_id', 'branch_id'];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date:Y-m-d',
            'admitted_on' => 'date:Y-m-d',
            'card_expires_on' => 'date:Y-m-d',
            'roll_no' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Human-friendly unique ID: 2-digit year + 5-digit serial, e.g. 2600001.
        static::created(function (Student $student) {
            if (! $student->student_uid) {
                $student->forceFill(['student_uid' => date('y').str_pad((string) $student->id, 5, '0', STR_PAD_LEFT)])->saveQuietly();
            }
        });
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(AcademicGroup::class, 'group_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class)->latest();
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(StudentLeave::class)->latest();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** The student's own portal login. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The parent's portal login (one parent can be linked to several children). */
    public function parentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }

    /** Best phone number for SMS: father, mother, guardian, then the emergency contact. */
    public function guardianPhone(): ?string
    {
        return collect([$this->father_phone, $this->mother_phone, $this->guardian_phone, $this->emergency_phone])
            ->first(fn ($phone) => filled($phone));
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? Storage::disk('students')->url($this->photo) : null;
    }

    public function fatherPhotoUrl(): ?string
    {
        return $this->father_photo ? Storage::disk('students')->url($this->father_photo) : null;
    }

    public function motherPhotoUrl(): ?string
    {
        return $this->mother_photo ? Storage::disk('students')->url($this->mother_photo) : null;
    }
}
