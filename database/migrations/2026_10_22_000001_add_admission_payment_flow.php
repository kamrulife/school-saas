<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->string('public_token', 64)->nullable()->unique()->after('ref_no');
            $table->timestamp('completed_at')->nullable()->after('fee_paid_on');
            $table->string('payment_gateway', 20)->nullable()->after('completed_at');
            $table->string('payment_reference', 120)->nullable()->after('payment_gateway');
        });

        DB::table('admission_applications')->orderBy('id')->each(function ($row) {
            DB::table('admission_applications')->where('id', $row->id)->update([
                'public_token' => Str::random(48),
                'completed_at' => $row->created_at,
            ]);
        });

        Schema::table('online_payments', function (Blueprint $table) {
            $table->dropForeign(['invoice_id']);
            $table->dropForeign(['student_id']);
        });

        Schema::table('online_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('invoice_id')->nullable()->change();
            $table->unsignedBigInteger('student_id')->nullable()->change();
            $table->foreignId('admission_application_id')->nullable()->after('student_id')
                ->constrained('admission_applications')->cascadeOnDelete();
            $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
            $table->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('online_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admission_application_id');
            $table->dropForeign(['invoice_id']);
            $table->dropForeign(['student_id']);
        });

        Schema::table('online_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('invoice_id')->nullable(false)->change();
            $table->unsignedBigInteger('student_id')->nullable(false)->change();
            $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
            $table->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
        });

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropColumn(['public_token', 'completed_at', 'payment_gateway', 'payment_reference']);
        });
    }
};
