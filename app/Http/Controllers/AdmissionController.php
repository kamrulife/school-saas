<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Activity;
use App\Models\AdmissionApplication;
use App\Models\OnlinePayment;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ImageOptimizer;
use App\Services\Payments\PaymentGateways;
use App\Services\SiteSettings;
use App\Services\WebsiteSettings;
use App\Services\SmsService;
use App\Support\Lookups;
use App\Support\Serial;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;

class AdmissionController extends Controller
{
    public function apply(PaymentGateways $gateways): Response
    {
        $fee = (float) app(SiteSettings::class)->get('admission_fee', 0);
        $feeRequired = app(SiteSettings::class)->get('admission_fee_required', '0') === '1' && $fee > 0;

        return Inertia::render('Site/Apply', [
            'title' => 'অনলাইন আবেদন',
            'classes' => Lookups::get('classes'),
            'genders' => Student::GENDERS,
            'bloodGroups' => Student::BLOOD_GROUPS,
            'admissionFee' => $fee,
            'feeRequired' => $feeRequired,
            'paymentGateways' => $feeRequired ? $gateways->enabled() : [],
        ]);
    }

    public function submit(Request $request, ImageOptimizer $optimizer, PaymentGateways $gateways): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $fee = (float) app(SiteSettings::class)->get('admission_fee', 0);
        $feeRequired = app(SiteSettings::class)->get('admission_fee_required', '0') === '1' && $fee > 0;

        if ($feeRequired && $gateways->enabled() === []) {
            return back()->withErrors(['payment' => 'Online admission payment is temporarily unavailable. Please try again later.']);
        }

        $year = (int) date('Y', strtotime($data['date_of_birth']));
        $min = (int) app(SiteSettings::class)->get('admission_min_birth_year', 2005);
        $max = (int) app(SiteSettings::class)->get('admission_max_birth_year', date('Y') - 3);
        if ($year < $min || $year > $max) {
            throw ValidationException::withMessages(['date_of_birth' => "Birth year must be between {$min} and {$max}."]);
        }

        $photo = $this->storeAdmissionPhoto($request, $optimizer, 'photo', 'app');
        $fatherPhoto = $this->storeAdmissionPhoto($request, $optimizer, 'father_photo', 'father');
        $motherPhoto = $this->storeAdmissionPhoto($request, $optimizer, 'mother_photo', 'mother');

        $password = Str::lower(Str::random(8));
        $email = $data['email'] ?? null;
        if (! $email || User::where('email', $email)->exists()) {
            $email = 'temp.'.Str::lower(Str::random(8)).'@admission.local';
        }
        $temp = User::create([
            'name' => $data['name'],
            'email' => $email,
            'password' => $password,
            'role' => User::ROLE_TEMP,
        ]);

        $application = AdmissionApplication::create([
            ...$data,
            'photo' => $photo,
            'father_photo' => $fatherPhoto,
            'mother_photo' => $motherPhoto,
            'ref_no' => Serial::next('admission_applications', 'ref_no', 'ADM-'.date('y'), 5),
            'exam_roll' => Serial::next('admission_applications', 'exam_roll', 'EX-'.date('y'), 4),
            'fee_amount' => $fee,
            'public_token' => Str::random(48),
            'completed_at' => $feeRequired ? null : now(),
            'status' => 'pending',
            'temp_user_id' => $temp->id,
        ]);

        if (! empty($data['email'])) {
            Mail::raw(
                "Your temporary admission login: {$temp->email} / {$password}. Reference {$application->ref_no}.",
                fn ($m) => $m->to($data['email'])->subject('Admission login')
            );
        }

        return redirect()->route('apply.status', $application->public_token)
            ->with('temp_login', ['email' => $temp->email, 'password' => $password]);
    }

    public function thanks(string $token, PaymentGateways $gateways, OnlinePaymentController $payments): Response
    {
        $application = AdmissionApplication::with('schoolClass')->where('public_token', $token)->firstOrFail();
        $application->load('schoolClass');
        $this->refreshAdmissionPayment($application, $payments);

        return Inertia::render('Site/ApplyThanks', [
            'title' => 'আবেদন গৃহীত',
            'refNo' => $application->ref_no,
            'name' => $application->name,
            'class_name' => $application->schoolClass?->name,
            'exam_roll' => $application->exam_roll,
            'temp_login' => session('temp_login'),
            'token' => $application->public_token,
            'completed' => $application->isComplete(),
            'fee_amount' => (float) $application->fee_amount,
            'fee_paid' => (float) $application->fee_paid,
            'payment_gateway' => $application->payment_gateway,
            'payment_reference' => $application->payment_reference,
            'payment_pending' => ! $application->isComplete() && OnlinePayment::where('admission_application_id', $application->id)->where('status', 'pending')->exists(),
            'paymentGateways' => $application->isComplete() ? [] : $gateways->enabled(),
        ]);
    }

    private function refreshAdmissionPayment(AdmissionApplication $application, OnlinePaymentController $payments): void
    {
        if ($application->isComplete()) {
            return;
        }

        $online = OnlinePayment::where('admission_application_id', $application->id)
            ->whereIn('status', ['pending', 'failed'])
            ->whereNotNull('gateway_ref')
            ->latest('id')
            ->first();

        if ($online) {
            $payments->confirm($online);
            $application->refresh();
        }
    }

    public function printForm(string $token): View
    {
        return view('admission.application-form', $this->applicationFormData($token, false));
    }

    public function downloadPdf(string $token)
    {
        $data = $this->applicationFormData($token, true);

        return Pdf::loadView('admission.application-form', $data)
            ->setPaper('a4')
            ->download('application-'.$data['application']->ref_no.'.pdf');
    }

    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', 'pending');
        $q = trim((string) $request->query('q', ''));

        $page = AdmissionApplication::with('schoolClass:id,name')
            ->when($status === 'pending', fn ($w) => $w->where('status', 'pending')->whereNotNull('completed_at'))
            ->when($status === 'awaiting_payment', fn ($w) => $w->where('status', 'pending')->whereNull('completed_at'))
            ->when(in_array($status, ['approved', 'rejected'], true), fn ($w) => $w->where('status', $status))
            ->when(in_array($status, ['selected', 'waiting'], true), fn ($w) => $w->where('list_status', $status))
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $w->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('ref_no', 'like', $like)->orWhere('father_phone', 'like', $like));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Admissions/Index', [
            'applications' => $page->getCollection()->map(fn (AdmissionApplication $a) => $this->card($a))->values(),
            'pagination' => [
                'current' => $page->currentPage(),
                'last' => $page->lastPage(),
                'total' => $page->total(),
                'prev' => $page->previousPageUrl(),
                'next' => $page->nextPageUrl(),
            ],
            'filters' => ['status' => $status, 'q' => $q],
            'counts' => [
                'pending' => AdmissionApplication::where('status', 'pending')->whereNotNull('completed_at')->count(),
                'awaiting_payment' => AdmissionApplication::where('status', 'pending')->whereNull('completed_at')->count(),
                'approved' => AdmissionApplication::where('status', 'approved')->count(),
                'rejected' => AdmissionApplication::where('status', 'rejected')->count(),
                'selected' => AdmissionApplication::where('list_status', 'selected')->count(),
                'waiting' => AdmissionApplication::where('list_status', 'waiting')->count(),
            ],
        ]);
    }

    public function show(AdmissionApplication $admission): Response
    {
        $admission->load(['schoolClass', 'student']);

        return Inertia::render('Admin/Admissions/Show', [
            'application' => $this->card($admission, true),
            'options' => [
                'sessions' => Lookups::get('sessions'),
                'sections' => Lookups::get('sections'),
                'shifts' => Lookups::get('shifts'),
            ],
            'defaults' => [
                'academic_session_id' => AcademicSession::where('is_current', true)->value('id'),
            ],
        ]);
    }

    public function edit(AdmissionApplication $admission): Response
    {
        if ($admission->status === 'approved' || $admission->student_id) {
            return redirect()
                ->route('admissions.show', $admission)
                ->with('error', 'Approved admissions cannot be edited. Open the student profile instead.');
        }

        $admission->load('schoolClass');
        $temp = $admission->temp_user_id
            ? User::query()->find($admission->temp_user_id, ['id', 'email', 'name'])
            : null;

        return Inertia::render('Admin/Admissions/Edit', [
            'application' => [
                ...$this->card($admission, true),
                'temp_email' => $temp?->email,
            ],
            'classes' => Lookups::get('classes'),
            'genders' => Student::GENDERS,
            'bloodGroups' => Student::BLOOD_GROUPS,
        ]);
    }

    public function update(Request $request, AdmissionApplication $admission, ImageOptimizer $optimizer): RedirectResponse
    {
        if ($admission->status === 'approved' || $admission->student_id) {
            return back()->with('error', 'Approved admissions cannot be edited.');
        }

        $data = $request->validate([
            ...$this->rules(),
            'exam_roll' => ['nullable', 'string', 'max:30'],
            'temp_email' => ['nullable', 'email', 'max:255'],
            'temp_password' => ['nullable', 'string', 'min:6', 'max:60'],
            'photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'father_photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'mother_photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ]);

        $tempEmail = $data['temp_email'] ?? null;
        $tempPassword = $data['temp_password'] ?? null;
        unset($data['temp_email'], $data['temp_password']);

        foreach (['photo' => 'student', 'father_photo' => 'father', 'mother_photo' => 'mother'] as $field => $prefix) {
            $stored = $this->storeAdmissionPhoto($request, $optimizer, $field, $prefix);
            if ($stored) {
                if ($admission->{$field} && Storage::disk('admissions')->exists($admission->{$field})) {
                    Storage::disk('admissions')->delete($admission->{$field});
                }
                $data[$field] = $stored;
            } else {
                unset($data[$field]);
            }
        }

        $admission->update($data);

        if ($admission->temp_user_id) {
            $temp = User::query()->find($admission->temp_user_id);
            if ($temp) {
                $updates = ['name' => $admission->name];
                if ($tempEmail && $tempEmail !== $temp->email) {
                    if (User::where('email', $tempEmail)->where('id', '!=', $temp->id)->exists()) {
                        return back()->withErrors(['temp_email' => 'This login email is already in use.']);
                    }
                    $updates['email'] = $tempEmail;
                }
                if (filled($tempPassword)) {
                    $updates['password'] = $tempPassword;
                }
                $temp->update($updates);
            }
        }

        Activity::record($request->user()->id, 'admission.updated', "Updated {$admission->ref_no}");

        return redirect()
            ->route('admissions.show', $admission)
            ->with('success', 'Application updated.');
    }

    public function approve(Request $request, AdmissionApplication $admission): RedirectResponse
    {
        if ($admission->status === 'approved') {
            return back()->with('error', 'This application was already approved.');
        }
        if (! $admission->isComplete()) {
            return back()->with('error', 'The application fee must be paid before approval.');
        }

        $data = $request->validate([
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'section_id' => ['nullable', Rule::exists('sections', 'id')->where('school_class_id', $admission->school_class_id)],
            'shift_id' => ['nullable', 'exists:shifts,id'],
            'roll_no' => ['nullable', 'integer', 'min:1', 'max:99999'],
        ]);

        $student = DB::transaction(function () use ($request, $admission, $data) {
            $sectionId = ! empty($data['section_id']) ? (int) $data['section_id'] : null;
            $rollNo = filled($data['roll_no'] ?? null)
                ? (int) $data['roll_no']
                : $this->nextRollNumber(
                    (int) $data['academic_session_id'],
                    (int) $admission->school_class_id,
                    $sectionId,
                );

            $photo = $this->copyAdmissionPhotoToStudent($admission->photo, 'student');
            $fatherPhoto = $this->copyAdmissionPhotoToStudent($admission->father_photo, 'father');
            $motherPhoto = $this->copyAdmissionPhotoToStudent($admission->mother_photo, 'mother');

            $student = Student::create([
                'name' => $admission->name,
                'name_bn' => $admission->name_bn,
                'gender' => $admission->gender,
                'date_of_birth' => $admission->date_of_birth,
                'blood_group' => $admission->blood_group,
                'religion' => $admission->religion,
                'birth_certificate_no' => $admission->birth_certificate_no,
                'photo' => $photo,
                'email' => $admission->email,
                'present_address' => $admission->present_address,
                'father_name' => $admission->father_name,
                'father_phone' => $admission->father_phone,
                'father_photo' => $fatherPhoto,
                'mother_name' => $admission->mother_name,
                'mother_phone' => $admission->mother_phone,
                'mother_photo' => $motherPhoto,
                'emergency_name' => $admission->father_name,
                'emergency_phone' => $admission->father_phone,
                'previous_school' => $admission->previous_school,
                'previous_class' => $admission->previous_class,
                'academic_session_id' => $data['academic_session_id'],
                'school_class_id' => $admission->school_class_id,
                'section_id' => $sectionId,
                'shift_id' => $data['shift_id'] ?? null,
                'group_id' => $admission->group_id,
                'roll_no' => $rollNo,
                'admitted_on' => now()->toDateString(),
                'status' => 'active',
            ]);

            $admission->update([
                'status' => 'approved',
                'student_id' => $student->id,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            return $student;
        });

        Activity::record($request->user()->id, 'admission.approved', "Approved {$admission->ref_no} as {$student->student_uid}");

        return redirect()
            ->route('print.student-file', ['student' => $student, 'autoprint' => 1])
            ->with('success', "{$student->name} was admitted ({$student->student_uid}) · Roll {$student->roll_no}. Print or download the student file.");
    }

    /** Next roll in the same session + class (+ section when set). */
    private function nextRollNumber(int $sessionId, int $classId, ?int $sectionId): int
    {
        $max = Student::query()
            ->where('academic_session_id', $sessionId)
            ->where('school_class_id', $classId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->lockForUpdate()
            ->max('roll_no');

        return ((int) $max) + 1;
    }

    private function copyAdmissionPhotoToStudent(?string $source, string $prefix): ?string
    {
        if (! $source || ! Storage::disk('admissions')->exists($source)) {
            return null;
        }

        $name = $prefix.'-'.bin2hex(random_bytes(8)).'.webp';
        Storage::disk('students')->put($name, Storage::disk('admissions')->get($source));

        return $name;
    }

    public function listStatus(Request $request, AdmissionApplication $admission): RedirectResponse
    {
        if (! $admission->isComplete()) {
            return back()->with('error', 'Complete payment before adding this application to a list.');
        }
        $data = $request->validate(['list_status' => ['required', 'in:selected,waiting,none']]);
        $admission->update(['list_status' => $data['list_status'] === 'none' ? null : $data['list_status']]);

        return back()->with('success', 'List updated.');
    }

    public function payFee(Request $request, AdmissionApplication $admission, SmsService $sms): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', 'in:cash,bank,bkash,nagad,ssl,qr,other'],
            'paid_on' => ['required', 'date'],
        ]);

        $newPaid = (float) $admission->fee_paid + (float) $data['amount'];
        $admission->update([
            'fee_paid' => $newPaid,
            'fee_method' => $data['method'],
            'fee_paid_on' => $data['paid_on'],
            'payment_gateway' => $data['method'],
            'payment_reference' => 'ADMIN-'.$request->user()->id.'-'.now()->format('YmdHis'),
            'completed_at' => $newPaid + 0.01 >= (float) $admission->fee_amount ? now() : $admission->completed_at,
        ]);
        Transaction::create([
            'type' => 'income',
            'category' => 'Admission Fee',
            'amount' => (float) $data['amount'],
            'date' => $data['paid_on'],
            'note' => $admission->ref_no.' · '.$admission->name.' · Manual '.$data['method'],
        ]);

        if ($admission->father_phone) {
            $sms->send($admission->father_phone, "Admission fee {$data['amount']} received for {$admission->ref_no}.", 'fee', null, $request->user()->id);
        }

        return back()->with('success', 'Admission payment recorded.');
    }

    public function cancel(Request $request, AdmissionApplication $admission): RedirectResponse
    {
        $admission->update(['status' => 'rejected', 'cancelled_at' => now(), 'remarks' => 'Admission cancelled', 'reviewed_by' => $request->user()->id]);

        return back()->with('success', 'Admission cancelled.');
    }

    public function destroy(Request $request, AdmissionApplication $admission): RedirectResponse
    {
        if ($admission->status === 'approved' || $admission->student_id) {
            return back()->with('error', 'Approved admissions linked to a student cannot be deleted.');
        }

        $ref = $admission->ref_no;
        $tempUserId = $admission->temp_user_id;

        foreach (['photo', 'father_photo', 'mother_photo'] as $field) {
            if ($admission->{$field} && Storage::disk('admissions')->exists($admission->{$field})) {
                Storage::disk('admissions')->delete($admission->{$field});
            }
        }

        $admission->delete();

        if ($tempUserId) {
            User::query()
                ->where('id', $tempUserId)
                ->where('role', User::ROLE_TEMP)
                ->delete();
        }

        Activity::record($request->user()->id, 'admission.deleted', "Deleted {$ref}");

        return redirect()
            ->route($request->input('redirect') === 'temp' ? 'admissions.temp' : 'admissions.index')
            ->with('success', 'Application deleted.');
    }

    public function blast(Request $request, SmsService $sms): RedirectResponse
    {
        $data = $request->validate(['list' => ['required', 'in:selected,waiting']]);
        $count = 0;

        foreach (AdmissionApplication::where('list_status', $data['list'])->whereNotNull('completed_at')->get() as $row) {
            if (! $row->father_phone) {
                continue;
            }
            $sms->send($row->father_phone, "You are on the {$data['list']} list. Ref {$row->ref_no}.", $data['list'], null, $request->user()->id);
            $count++;
        }

        return back()->with('success', "{$count} SMS saved.");
    }

    public function reject(Request $request, AdmissionApplication $admission): RedirectResponse
    {
        if ($admission->status === 'approved') {
            return back()->with('error', 'An approved application cannot be rejected.');
        }

        $data = $request->validate(['remarks' => ['nullable', 'string', 'max:500']]);

        $admission->update([
            'status' => 'rejected',
            'remarks' => $data['remarks'] ?? $admission->remarks,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        Activity::record($request->user()->id, 'admission.rejected', "Rejected {$admission->ref_no}");

        return back()->with('success', 'Application rejected.');
    }

    private function rules(): array
    {
        $phone = ['required', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'];

        return [
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'gender' => ['required', Rule::in(Student::GENDERS)],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'blood_group' => ['nullable', Rule::in(Student::BLOOD_GROUPS)],
            'religion' => ['nullable', 'string', 'max:30'],
            'birth_certificate_no' => ['nullable', 'string', 'max:30'],
            'photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'father_photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'mother_photo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'father_name' => ['required', 'string', 'max:120'],
            'father_phone' => $phone,
            'mother_name' => ['nullable', 'string', 'max:120'],
            'mother_phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'present_address' => ['nullable', 'string', 'max:255'],
            'previous_school' => ['nullable', 'string', 'max:160'],
            'previous_class' => ['nullable', 'string', 'max:50'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
        ];
    }

    private function storeAdmissionPhoto(Request $request, ImageOptimizer $optimizer, string $field, string $prefix): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        try {
            $contents = $optimizer->toWebp($request->file($field), 200 * 1024, 512, square: true);
        } catch (RuntimeException) {
            throw ValidationException::withMessages([$field => 'This image could not be processed. Try a different file.']);
        }

        $name = $prefix.'-'.bin2hex(random_bytes(8)).'.webp';
        Storage::disk('admissions')->put($name, $contents);

        return $name;
    }

    private function applicationFormData(string $token, bool $pdf): array
    {
        $application = AdmissionApplication::with('schoolClass')->where('public_token', $token)->firstOrFail();
        abort_unless($application->isComplete(), 403, 'Complete payment before downloading the application form.');

        $settings = app(SiteSettings::class);
        $website = app(WebsiteSettings::class);
        $schoolBn = $website->schoolName();
        $schoolEn = trim((string) ($settings->get('site_name') ?: ''));
        if ($schoolEn === $schoolBn) {
            $schoolEn = '';
        }
        $logoFile = $settings->get('admission_form_logo') ?: $settings->get('header_logo');

        return [
            'application' => $application,
            'siteName' => $schoolBn,
            'siteNameEn' => $schoolEn,
            'address' => trim((string) preg_replace('/\s+/', ' ', (string) $website->get('web_address'))),
            'eiin' => trim((string) $website->get('web_eiin')),
            'instituteCode' => trim((string) $website->get('web_college_code')),
            'sessionName' => AcademicSession::query()->where('is_current', true)->value('name') ?: $application->created_at?->format('Y'),
            'logo' => $this->settingImage($settings, $logoFile, $pdf),
            'watermark' => $this->settingImage($settings, $settings->get('admission_watermark'), $pdf),
            'pdf' => $pdf,
            'photo' => $this->admissionPhotoSrc($application->photo, $pdf),
            'father_photo' => $this->admissionPhotoSrc($application->father_photo, $pdf),
            'mother_photo' => $this->admissionPhotoSrc($application->mother_photo, $pdf),
        ];
    }

    private function admissionPhotoSrc(?string $file, bool $pdf): ?string
    {
        if (! $file || ! Storage::disk('admissions')->exists($file)) {
            return null;
        }

        return $pdf ? Storage::disk('admissions')->path($file) : Storage::disk('admissions')->url($file);
    }

    private function settingImage(SiteSettings $settings, ?string $file, bool $pdf): ?string
    {
        if (! $file || ! $settings->disk()->exists($file)) {
            return null;
        }

        return $pdf ? $settings->disk()->path($file) : $settings->url($file);
    }

    private function card(AdmissionApplication $a, bool $full = false): array
    {
        $base = [
            'id' => $a->id,
            'ref_no' => $a->ref_no,
            'name' => $a->name,
            'name_bn' => $a->name_bn,
            'gender' => $a->gender,
            'photo_url' => $a->photoUrl(),
            'father_photo_url' => $a->fatherPhotoUrl(),
            'mother_photo_url' => $a->motherPhotoUrl(),
            'class_name' => $a->schoolClass?->name,
            'school_class_id' => $a->school_class_id,
            'father_name' => $a->father_name,
            'father_phone' => $a->father_phone,
            'status' => $a->status,
            'list_status' => $a->list_status,
            'exam_roll' => $a->exam_roll,
            'fee_amount' => (float) $a->fee_amount,
            'fee_paid' => (float) $a->fee_paid,
            'fee_method' => $a->fee_method,
            'completed' => $a->isComplete(),
            'completed_at' => $a->completed_at?->toIso8601String(),
            'payment_gateway' => $a->payment_gateway,
            'payment_reference' => $a->payment_reference,
            'public_token' => $a->public_token,
            'created_at' => $a->created_at?->toIso8601String(),
            'student_id' => $a->student_id,
            'temp_user_id' => $a->temp_user_id,
        ];

        return $full ? [
            ...$base,
            ...$a->only([
                'religion', 'blood_group', 'birth_certificate_no', 'mother_name', 'mother_phone',
                'email', 'present_address', 'previous_school', 'previous_class', 'remarks',
            ]),
            'date_of_birth' => $a->date_of_birth?->toDateString(),
        ] : $base;
    }
}
