<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30);
            $table->string('name', 80);
            $table->string('title', 160);
            $table->text('body')->nullable();
            $table->string('accent', 20)->default('#1e3a5f');
            $table->string('footer', 160)->nullable();
            $table->boolean('show_photo')->default(true);
            $table->boolean('show_qr')->default(true);
            $table->boolean('is_default')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        $rows = [
            [
                'kind' => 'testimonial',
                'name' => 'Default testimonial',
                'title' => 'Testimonial',
                'body' => "This is to certify that {name}, son/daughter of {father_name}, ID {student_uid}, was a regular student of {class} in session {session}.\n\nDuring this period his/her conduct, character and academic performance were found satisfactory. We wish him/her every success in life.",
                'footer' => 'Head of institution',
            ],
            [
                'kind' => 'certificate',
                'name' => 'Default character certificate',
                'title' => 'Character Certificate',
                'body' => "This is to certify that {name}, son/daughter of {father_name}, ID {student_uid}, of class {class} (session {session}) bears a good moral character.\n\nDate of birth: {date_of_birth}. Admitted on: {admitted_on}.",
                'footer' => 'Head of institution',
            ],
            [
                'kind' => 'transfer',
                'name' => 'Default transfer certificate',
                'title' => 'Transfer Certificate',
                'body' => "This is to certify that {name}, son/daughter of {father_name}, ID {student_uid}, was a student of {class}, section {section}, session {session}.\n\nHe/she is released from this institution on request. Date of birth: {date_of_birth}. Admitted on: {admitted_on}. This transfer certificate is issued on {today}.",
                'footer' => 'Head of institution',
            ],
            [
                'kind' => 'id_card',
                'name' => 'Default ID card',
                'title' => 'Student Identity Card',
                'body' => 'If found, please return to the school office.',
                'footer' => 'Valid for the current session',
            ],
            [
                'kind' => 'admit_card',
                'name' => 'Default admit card',
                'title' => 'Admit Card',
                'body' => 'Bring this card to every exam. Seat: {seat}',
                'footer' => 'Controller of examinations',
            ],
        ];

        foreach ($rows as $row) {
            DB::table('document_templates')->insert([
                ...$row,
                'accent' => '#1e3a5f',
                'show_photo' => true,
                'show_qr' => true,
                'is_default' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_templates');
    }
};
