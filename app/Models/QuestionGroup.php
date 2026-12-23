<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionGroup extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id','name'];

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
