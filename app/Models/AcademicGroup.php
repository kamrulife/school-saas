<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicGroup extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id','name', 'position'];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'group_id');
    }
}
