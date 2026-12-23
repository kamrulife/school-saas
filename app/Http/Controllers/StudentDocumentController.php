<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Student;
use App\Models\StudentDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Birth certificates, previous mark sheets etc. Kept on the private disk, served only to signed-in staff. */
class StudentDocumentController extends Controller
{
    public function store(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(StudentDocument::TYPES)],
            'title' => ['nullable', 'string', 'max:120'],
            'file' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:5120'],
        ], ['file.max' => 'The file may not be larger than 5 MB.']);

        $file = $request->file('file');
        $path = $file->storeAs("student-documents/{$student->id}", bin2hex(random_bytes(10)).'.'.$file->extension(), 'local');

        $student->documents()->create([
            'type' => $data['type'],
            'title' => trim($data['title'] ?? '') ?: str_replace('_', ' ', ucfirst($data['type'])),
            'path' => $path,
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
        ]);

        Activity::record($request->user()->id, 'student.document', "Uploaded a document for {$student->name}");

        return back()->with('success', 'Document uploaded.');
    }

    public function show(Student $student, StudentDocument $document): StreamedResponse
    {
        abort_unless($document->student_id === $student->id && Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->response($document->path, $document->title.'.'.pathinfo($document->path, PATHINFO_EXTENSION), [
            'Content-Type' => $document->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="'.addslashes(basename($document->path)).'"',
        ]);
    }

    public function destroy(Request $request, Student $student, StudentDocument $document): RedirectResponse
    {
        abort_unless($document->student_id === $student->id, 404);

        Storage::disk('local')->delete($document->path);
        $document->delete();

        Activity::record($request->user()->id, 'student.document', "Removed a document of {$student->name}");

        return back()->with('success', 'Document removed.');
    }
}
