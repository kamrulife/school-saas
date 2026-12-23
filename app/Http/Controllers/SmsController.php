<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\SmsService;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SmsController extends Controller
{
    public function index(): Response
    {
        $logs = \App\Models\SmsLog::with('student:id,name,student_uid')->latest()->limit(80)->get()->map(fn ($l) => [
            'id' => $l->id,
            'recipient' => $l->recipient,
            'student' => $l->student?->name,
            'message' => $l->message,
            'type' => $l->type,
            'status' => $l->status,
            'response' => $l->response,
            'created_at' => $l->created_at?->toIso8601String(),
        ]);

        return Inertia::render('Admin/Sms/Index', [
            'logs' => $logs,
            'gatewayConnected' => app(SmsService::class)->isConfigured(),
            'lookups' => Lookups::many(['students', 'classes']),
            'types' => [
                ['value' => 'manual', 'label' => 'General'],
                ['value' => 'attendance', 'label' => 'Attendance'],
                ['value' => 'result', 'label' => 'Result'],
                ['value' => 'due', 'label' => 'Due reminder'],
                ['value' => 'admission', 'label' => 'Admission'],
                ['value' => 'selected', 'label' => 'Selection list'],
                ['value' => 'waiting', 'label' => 'Waiting list'],
                ['value' => 'fee', 'label' => 'Fee receipt'],
                ['value' => 'birthday', 'label' => 'Birthday'],
                ['value' => 'holiday', 'label' => 'Holiday'],
            ],
        ]);
    }

    public function store(Request $request, SmsService $sms): RedirectResponse
    {
        $data = $request->validate([
            'scope' => ['required', 'in:number,student,class'],
            'phone' => ['nullable', 'string', 'max:20'],
            'student_id' => ['nullable', 'exists:students,id'],
            'class_id' => ['nullable', 'exists:school_classes,id'],
            'type' => ['nullable', 'in:manual,attendance,result,due,admission,selected,waiting,fee,birthday,holiday'],
            'message' => ['required', 'string', 'max:480'],
        ]);

        $targets = collect();

        if ($data['scope'] === 'number' && filled($data['phone'] ?? null)) {
            $targets->push(['phone' => $data['phone'], 'student_id' => null]);
        } elseif ($data['scope'] === 'student' && ! empty($data['student_id'])) {
            $student = Student::find($data['student_id']);
            if ($student?->guardianPhone()) {
                $targets->push(['phone' => $student->guardianPhone(), 'student_id' => $student->id]);
            }
        } elseif ($data['scope'] === 'class' && ! empty($data['class_id'])) {
            foreach (Student::where('status', 'active')->where('school_class_id', $data['class_id'])->get() as $student) {
                if ($student->guardianPhone()) {
                    $targets->push(['phone' => $student->guardianPhone(), 'student_id' => $student->id]);
                }
            }
        }

        if ($targets->isEmpty()) {
            return back()->withErrors(['phone' => 'No phone number found for that selection.']);
        }

        $sent = 0;
        foreach ($targets as $target) {
            $log = $sms->send($target['phone'], $data['message'], $data['type'] ?? 'manual', $target['student_id'], $request->user()->id);
            $sent += $log->status === 'sent' ? 1 : 0;
        }

        if (! $sms->isConfigured()) {
            return back()->with('success', $targets->count().' message(s) saved to the outbox.');
        }

        $failed = $targets->count() - $sent;

        return $failed
            ? back()->with('error', "{$sent} sent, {$failed} failed. See the outbox for the reason.")
            : back()->with('success', "{$sent} SMS sent.");
    }
}
