<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AdmissionApplication extends Model
{
    use BelongsToBranch, BelongsToSchool;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date:Y-m-d',
            'reviewed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'fee_paid_on' => 'date:Y-m-d',
            'completed_at' => 'datetime',
            'fee_amount' => 'float',
            'fee_paid' => 'float',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function onlinePayments()
    {
        return $this->hasMany(OnlinePayment::class);
    }

    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? Storage::disk('admissions')->url($this->photo) : null;
    }

    public function fatherPhotoUrl(): ?string
    {
        return $this->father_photo ? Storage::disk('admissions')->url($this->father_photo) : null;
    }

    public function motherPhotoUrl(): ?string
    {
        return $this->mother_photo ? Storage::disk('admissions')->url($this->mother_photo) : null;
    }
}
