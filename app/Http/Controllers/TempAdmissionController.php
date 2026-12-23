<?php

namespace App\Http\Controllers;

use App\Models\AdmissionApplication;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class TempAdmissionController extends Controller
{
    public function __invoke(): Response
    {
        $rows = AdmissionApplication::with(['schoolClass:id,name'])
            ->whereNotNull('temp_user_id')
            ->latest()
            ->limit(80)
            ->get();

        $emails = User::query()->whereIn('id', $rows->pluck('temp_user_id')->filter())->pluck('email', 'id');

        return Inertia::render('Admin/Admissions/Temp', [
            'rows' => $rows->map(fn (AdmissionApplication $a) => [
                'id' => $a->id,
                'ref_no' => $a->ref_no,
                'name' => $a->name,
                'class_name' => $a->schoolClass?->name,
                'exam_roll' => $a->exam_roll,
                'status' => $a->status,
                'list_status' => $a->list_status,
                'student_id' => $a->student_id,
                'email' => $emails[$a->temp_user_id] ?? null,
                'fee_paid' => (float) $a->fee_paid,
                'fee_amount' => (float) $a->fee_amount,
            ])->values(),
        ]);
    }
}
