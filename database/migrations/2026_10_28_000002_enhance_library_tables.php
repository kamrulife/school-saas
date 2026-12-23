<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('accession_no', 40)->nullable()->unique()->after('id');
            $table->string('publisher', 120)->nullable()->after('author');
            $table->unsignedSmallInteger('published_year')->nullable()->after('publisher');
            $table->text('note')->nullable()->after('copies');
            $table->boolean('is_active')->default(true)->after('note');
        });

        Schema::table('book_issues', function (Blueprint $table) {
            $table->string('issue_no', 40)->nullable()->unique()->after('id');
            $table->string('note')->nullable()->after('fine');
            $table->foreignId('issued_by')->nullable()->after('note')->constrained('users')->nullOnDelete();
            $table->foreignId('returned_by')->nullable()->after('issued_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('book_issues', function (Blueprint $table) {
            $table->dropConstrainedForeignId('returned_by');
            $table->dropConstrainedForeignId('issued_by');
            $table->dropColumn(['issue_no', 'note']);
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['accession_no', 'publisher', 'published_year', 'note', 'is_active']);
        });
    }
};
