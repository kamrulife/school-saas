<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\DocumentTemplate;
use App\Models\Exam;
use App\Models\Student;
use App\Services\DocumentRenderer;
use App\Services\ImageOptimizer;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class DocumentTemplateController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Documents/Index', [
            'templates' => DocumentTemplate::query()->orderBy('kind')->orderBy('name')->get()->map(fn (DocumentTemplate $t) => $this->card($t)),
            'kinds' => DocumentTemplate::KINDS,
        ]);
    }

    public function create(Request $request): Response
    {
        $kind = (string) $request->query('kind', 'certificate');
        abort_unless(isset(DocumentTemplate::KINDS[$kind]), 404);

        return Inertia::render('Admin/Documents/Form', [
            'template' => null,
            'kind' => $kind,
            'kinds' => DocumentTemplate::KINDS,
            'placeholders' => DocumentTemplate::PLACEHOLDERS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data = [...$data, ...$this->applyUploads($request)];
        $template = DocumentTemplate::create([...$data, 'created_by' => $request->user()->id]);
        $this->syncDefault($template);

        Activity::record($request->user()->id, 'document.template.created', 'Created '.$template->name);

        return redirect()->route('documents.index')->with('success', 'Template saved.');
    }

    public function edit(DocumentTemplate $document): Response
    {
        return Inertia::render('Admin/Documents/Form', [
            'template' => $this->card($document, true),
            'kind' => $document->kind,
            'kinds' => DocumentTemplate::KINDS,
            'placeholders' => DocumentTemplate::PLACEHOLDERS,
        ]);
    }

    public function update(Request $request, DocumentTemplate $document): RedirectResponse
    {
        $data = $this->validated($request, $document);
        $data = [...$data, ...$this->applyUploads($request, $document)];
        $document->update($data);
        $this->syncDefault($document->fresh());

        return redirect()->route('documents.index')->with('success', 'Template updated.');
    }

    public function uploadBackground(Request $request, DocumentTemplate $document): RedirectResponse
    {
        $request->validate([
            'background' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:8192'],
        ]);

        $this->deleteFile($document->background);
        $document->update(['background' => $this->storeImage($request, 'background', 'bg')]);

        return back()->with('success', 'Background uploaded.');
    }

    public function destroy(DocumentTemplate $document): RedirectResponse
    {
        $this->deleteAssets($document);
        $document->delete();

        return back()->with('success', 'Template deleted.');
    }

    public function generate(Request $request): Response
    {
        $kind = (string) $request->query('kind', 'testimonial');
        abort_unless(isset(DocumentTemplate::KINDS[$kind]), 404);

        return Inertia::render('Admin/Documents/Generate', [
            'kind' => $kind,
            'kinds' => DocumentTemplate::KINDS,
            'templates' => DocumentTemplate::query()->where('kind', $kind)->orderByDesc('is_default')->orderBy('name')->get()->map(fn (DocumentTemplate $t) => $this->card($t)),
            'lookups' => Lookups::many(['students', 'classes', 'sections', 'exams']),
        ]);
    }

    public function print(Request $request, DocumentRenderer $renderer): Response
    {
        $data = $request->validate([
            'template_id' => ['required', 'exists:document_templates,id'],
            'student_id' => ['nullable', 'exists:students,id'],
            'class_id' => ['nullable', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'exam_id' => ['nullable', 'exists:exams,id'],
        ]);

        $template = DocumentTemplate::findOrFail($data['template_id']);
        $exam = ! empty($data['exam_id']) ? Exam::find($data['exam_id']) : null;

        if (in_array($template->kind, ['admit_card'], true)) {
            abort_unless($exam, 422, 'Pick an exam for admit cards.');
        }

        $students = $this->students($data);

        return Inertia::render('Print/Document', [
            'template' => [
                'kind' => $template->kind,
                'kind_label' => DocumentTemplate::KINDS[$template->kind],
                'accent' => $template->accent,
                'background_url' => $template->backgroundUrl(),
                'show_photo' => $template->show_photo,
                'show_qr' => $template->show_qr,
                'page_layout' => $template->page_layout ?: 'landscape',
                'layout_width' => $template->pageWidth(),
                'layout_height' => $template->pageHeight(),
                'top_space' => (int) ($template->top_space ?? 20),
                'bottom_space' => (int) ($template->bottom_space ?? 20),
                'left_space' => (int) ($template->left_space ?? 20),
                'right_space' => (int) ($template->right_space ?? 20),
            ],
            'exam' => $exam ? $exam->only(['id', 'name', 'starts_on', 'ends_on']) : null,
            'rows' => $students->map(fn (Student $s) => $renderer->payload($template, $s, $exam))->values(),
        ]);
    }

    private function students(array $data)
    {
        if (! empty($data['student_id'])) {
            return Student::with(['schoolClass', 'section', 'academicSession'])->whereKey($data['student_id'])->get();
        }

        return Student::with(['schoolClass', 'section', 'academicSession'])
            ->where('status', 'active')
            ->when($data['class_id'] ?? null, fn ($q, $v) => $q->where('school_class_id', $v))
            ->when($data['section_id'] ?? null, fn ($q, $v) => $q->where('section_id', $v))
            ->orderBy('roll_no')->orderBy('name')
            ->limit(200)
            ->get();
    }

    private function validated(Request $request, ?DocumentTemplate $ignore = null): array
    {
        $data = $request->validate([
            'kind' => ['required', 'in:'.implode(',', array_keys(DocumentTemplate::KINDS))],
            'name' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['nullable', 'string', 'max:20000'],
            'accent' => ['required', 'string', 'max:20'],
            'footer' => ['nullable', 'string', 'max:160'],
            'sign_left' => ['nullable', 'string', 'max:80'],
            'wish_text' => ['nullable', 'string', 'max:200'],
            'school_address' => ['nullable', 'string', 'max:200'],
            'page_layout' => ['nullable', 'in:portrait,landscape,custom'],
            'layout_width' => ['nullable', 'integer', 'min:40', 'max:420'],
            'layout_height' => ['nullable', 'integer', 'min:40', 'max:420'],
            'photo_style' => ['nullable', 'integer', 'in:1,2'],
            'photo_size' => ['nullable', 'integer', 'min:20', 'max:400'],
            'top_space' => ['nullable', 'integer', 'min:0', 'max:200'],
            'bottom_space' => ['nullable', 'integer', 'min:0', 'max:200'],
            'right_space' => ['nullable', 'integer', 'min:0', 'max:200'],
            'left_space' => ['nullable', 'integer', 'min:0', 'max:200'],
            'qr_field' => ['nullable', 'in:name,birthday,register_no,roll'],
            'show_photo' => ['boolean'],
            'show_qr' => ['boolean'],
            'is_default' => ['boolean'],
            'background' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:8192'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);
        unset($data['background'], $data['logo'], $data['signature']);

        $card = in_array($data['kind'], ['id_card', 'admit_card'], true);
        $data['page_layout'] ??= $card ? 'custom' : 'landscape';
        $data['photo_style'] ??= 1;
        $data['photo_size'] ??= $data['kind'] === 'id_card' ? 70 : 70;
        $data['top_space'] ??= $data['kind'] === 'id_card' ? 8 : ($data['kind'] === 'admit_card' ? 16 : 80);
        $data['bottom_space'] ??= $data['kind'] === 'id_card' ? 8 : ($data['kind'] === 'admit_card' ? 16 : 72);
        $data['right_space'] ??= $data['kind'] === 'id_card' ? 8 : ($data['kind'] === 'admit_card' ? 16 : 80);
        $data['left_space'] ??= $data['kind'] === 'id_card' ? 8 : ($data['kind'] === 'admit_card' ? 16 : 80);
        $data['qr_field'] ??= 'register_no';
        $data['layout_width'] ??= $data['kind'] === 'id_card' ? 86 : ($data['kind'] === 'admit_card' ? 210 : ($data['page_layout'] === 'portrait' ? 210 : 297));
        $data['layout_height'] ??= $data['kind'] === 'id_card' ? 54 : ($data['kind'] === 'admit_card' ? 148 : ($data['page_layout'] === 'portrait' ? 297 : 210));

        return $data;
    }

    /** @return array<string, string|null> */
    private function applyUploads(Request $request, ?DocumentTemplate $existing = null): array
    {
        $files = [];

        foreach (['background' => 'bg', 'logo' => 'logo', 'signature' => 'sign'] as $field => $prefix) {
            if ($request->hasFile($field)) {
                $this->deleteFile($existing?->{$field});
                $files[$field] = $this->storeImage($request, $field, $prefix);
            } elseif ($request->boolean('remove_'.$field)) {
                $this->deleteFile($existing?->{$field});
                $files[$field] = null;
            }
        }

        return $files;
    }

    private function storeImage(Request $request, string $field, string $prefix): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        $file = $request->file($field);
        $maxEdge = $field === 'background' ? 2400 : 900;
        $maxBytes = $field === 'background' ? 800 * 1024 : 250 * 1024;

        try {
            $contents = app(ImageOptimizer::class)->toWebp($file, $maxBytes, $maxEdge);
            $name = $prefix.'-'.bin2hex(random_bytes(8)).'.webp';
        } catch (RuntimeException) {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                throw ValidationException::withMessages([$field => 'This image could not be processed. Try a different file.']);
            }
            $contents = (string) file_get_contents($file->getRealPath());
            $name = $prefix.'-'.bin2hex(random_bytes(8)).'.'.$ext;
        }

        Storage::disk('documents')->put($name, $contents);

        return $name;
    }

    private function deleteFile(?string $file): void
    {
        if ($file) {
            Storage::disk('documents')->delete($file);
        }
    }

    private function deleteAssets(DocumentTemplate $template): void
    {
        $this->deleteFile($template->background);
        $this->deleteFile($template->logo);
        $this->deleteFile($template->signature);
    }

    private function syncDefault(DocumentTemplate $template): void
    {
        if (! $template->is_default) {
            return;
        }

        DocumentTemplate::query()
            ->where('kind', $template->kind)
            ->where('id', '!=', $template->id)
            ->update(['is_default' => false]);
    }

    private function card(DocumentTemplate $t, bool $full = false): array
    {
        $base = [
            'id' => $t->id,
            'kind' => $t->kind,
            'kind_label' => DocumentTemplate::KINDS[$t->kind] ?? $t->kind,
            'name' => $t->name,
            'title' => $t->title,
            'is_default' => $t->is_default,
            'has_background' => (bool) $t->background,
            'background_url' => $t->backgroundUrl(),
        ];

        return $full ? [
            ...$base,
            'body' => $t->body,
            'accent' => $t->accent,
            'footer' => $t->footer,
            'sign_left' => $t->sign_left,
            'wish_text' => $t->wish_text,
            'school_address' => $t->school_address,
            'page_layout' => $t->page_layout ?: 'landscape',
            'layout_width' => $t->layout_width,
            'layout_height' => $t->layout_height,
            'photo_style' => (int) ($t->photo_style ?: 1),
            'photo_size' => (int) ($t->photo_size ?: 100),
            'top_space' => (int) ($t->top_space ?? 20),
            'bottom_space' => (int) ($t->bottom_space ?? 20),
            'right_space' => (int) ($t->right_space ?? 20),
            'left_space' => (int) ($t->left_space ?? 20),
            'qr_field' => $t->qr_field ?: 'register_no',
            'show_photo' => $t->show_photo,
            'show_qr' => $t->show_qr,
            'background_url' => $t->backgroundUrl(),
            'logo_url' => $t->logoUrl(),
            'signature_url' => $t->signatureUrl(),
        ] : $base;
    }
}
