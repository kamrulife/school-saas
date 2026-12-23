<?php

use App\Models\Student;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Student::query()
            ->where('photo', 'like', 'demo-%')
            ->each(function (Student $student) {
                if ($student->photo) {
                    Storage::disk('students')->delete($student->photo);
                }
                $student->forceFill(['photo' => null])->saveQuietly();
            });
    }

    public function down(): void
    {
        //
    }
};
