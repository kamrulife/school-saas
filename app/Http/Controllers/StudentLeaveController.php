<?php

namespace App\Http\Controllers;

use App\Models\StudentLeave;
use App\Services\PortalAccess;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentLeaveController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Leaves/Students', [
            'rows' => StudentLeave::query()
                ->with([
                    'student:id,name,student_uid,school_class_id,section_id',
                    'student.schoolClass:id,name',
                    'student.section:id,name',
                    'reviewer:id,name',
                ])
                ->latest()
                ->limit(120)
                ->get()
                ->map(fn (StudentLeave $l) => $this->payload($l)),
            'lookups' => Lookups::many(['students']),
            'types' => StudentLeave::TYPES,
        ]);
    }

    public function store(Request $request, PortalAccess $access): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'type' => ['required', 'in:'.implode(',', StudentLeave::TYPES)],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($request->user()->isPortal()) {
            $access->student($request->user(), (int) $data['student_id']);
        }

        $file = $data['attachment'] ?? null;
        unset($data['attachment']);

        $leave = StudentLeave::create($data);

        if ($file) {
            $path = $file->storeAs(
                "student-leaves/{$leave->student_id}",
                bin2hex(random_bytes(10)).'.'.$file->extension(),
                'local'
            );
            $leave->update(['attachment' => $path]);
        }

        return back()->with('success', 'Leave application submitted.');
    }

    public function decide(Request $request, StudentLeave $leave): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $leave->update([
            'status' => $data['status'],
            'reviewed_by' => $request->user()->id,
            'admin_note' => $data['admin_note'] ?? $leave->admin_note,
        ]);

        return back()->with('success', 'Leave '.$data['status'].'.');
    }

    public function attachment(Request $request, StudentLeave $leave, PortalAccess $access): StreamedResponse
    {
        abort_unless($leave->hasAttachment(), 404);

        $user = $request->user();
        if ($user->isPortal()) {
            $access->student($user, (int) $leave->student_id);
        } elseif (! $user->isStaff()) {
            abort(403);
        }

        $name = 'leave-'.$leave->id.'.'.pathinfo($leave->attachment, PATHINFO_EXTENSION);

        return Storage::disk('local')->response($leave->attachment, $name, [
            'Content-Type' => Storage::disk('local')->mimeType($leave->attachment) ?: 'application/octet-stream',
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(StudentLeave $l): array
    {
        $student = $l->student;

        return [
            'id' => $l->id,
            'student_id' => $l->student_id,
            'student' => $student?->name,
            'student_uid' => $student?->student_uid,
            'class_name' => $student?->schoolClass?->name,
            'section_name' => $student?->section?->name,
            'type' => $l->type ?: 'casual',
            'from_date' => $l->from_date?->toDateString(),
            'to_date' => $l->to_date?->toDateString(),
            'days' => $l->days(),
            'reason' => $l->reason,
            'details' => $l->details,
            'status' => $l->status,
            'admin_note' => $l->admin_note,
            'has_attachment' => $l->hasAttachment(),
            'attachment_url' => $l->attachmentUrl(),
            'reviewed_by' => $l->reviewer?->name,
            'applied_on' => $l->created_at?->toDateString(),
            'created_at' => $l->created_at?->toIso8601String(),
        ];
    }
}
