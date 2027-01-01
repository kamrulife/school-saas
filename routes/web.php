<?php

use App\Http\Controllers\AccountsController;
use App\Http\Controllers\ActivityReportController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceDeviceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\StorageCleanupController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\MobileAuthController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\ClassTestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\DocumentTemplateController;
use App\Http\Controllers\DueController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\HubController;
use App\Http\Controllers\IdRollController;
use App\Http\Controllers\MarksController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PointController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\PushController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\RegistrationCardController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionBankController;
use App\Http\Controllers\QuestionPaperController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\AcademicsController;
use App\Http\Controllers\PublicResultController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\OnlineExamController;
use App\Http\Controllers\OnlinePaymentController;
use App\Http\Controllers\PortalOnlineExamController;
use App\Http\Controllers\PaymentSettingsController;
use App\Http\Controllers\SmsSettingsController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentDocumentController;
use App\Http\Controllers\StudentLeaveController;
use App\Http\Controllers\StudentLoginController;
use App\Http\Controllers\AdmitCardController;
use App\Http\Controllers\AdmitScanController;
use App\Http\Controllers\IdScanController;
use App\Http\Controllers\SeatPlanController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SupportDeskController;
use App\Http\Controllers\TempAdmissionController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryExpenseController;
use App\Http\Controllers\InventoryPurchaseController;
use App\Http\Controllers\InventoryDistributionController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\LiveChatController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TeacherDeskController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\LiveClassController;
use App\Http\Controllers\ZoomSettingsController;
use App\Http\Controllers\FrontendThemeController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VisitorPublicController;
use App\Http\Controllers\WebsiteSettingsController;
use App\Http\Controllers\ZkTecoController;
use App\Models\WebPerson;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ZKTeco ADMS (no auth / CSRF — device firmware)
|--------------------------------------------------------------------------
| Many devices call /iclock/cdata (without /api). API twin lives in routes/api.php.
*/
Route::match(['get', 'post'], '/iclock/cdata', [ZkTecoController::class, 'handlePushData']);
Route::match(['get', 'post'], '/zkteco/iclock/cdata', [ZkTecoController::class, 'handlePushData']);

/*
|--------------------------------------------------------------------------
| PWA assets
|--------------------------------------------------------------------------
| vite-plugin-pwa emits the service worker + manifest into public/build.
| A service worker may only control paths at or below its own URL, so we
| expose it at the site root with `Service-Worker-Allowed: /`.
*/
Route::get('/sw.js', function () {
    $file = public_path('build/sw.js');
    abort_unless(is_file($file), 404, 'Service worker not built yet. Run "npm run build".');

    return response()->file($file, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
})->name('pwa.sw');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/pwa-icon/{size}.png', [PwaController::class, 'icon'])->where('size', '180|192|512')->name('pwa.icon');

/*
|--------------------------------------------------------------------------
| Guest routes
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| SaaS platform (central domain only) + custom-domain verify
|--------------------------------------------------------------------------
*/
Route::get('/saas-domain-verify.txt', \App\Http\Controllers\SaasDomainVerifyController::class)->name('saas.domain-verify');

// Apex "/" → SaaS frontend on central host; school site on subdomain / custom domain
Route::get('/', function (\App\Services\SchoolContext $ctx) {
    if ($ctx->isPlatform()) {
        return app(\App\Http\Controllers\Saas\MarketingController::class)->home($ctx);
    }

    return app(SiteController::class)->home(request());
})->name('saas.home');
Route::redirect('/saas', '/');
Route::get('/pricing', [\App\Http\Controllers\Saas\MarketingController::class, 'pricing'])->name('saas.pricing');
Route::get('/features', [\App\Http\Controllers\Saas\MarketingController::class, 'features'])->name('saas.features');
Route::get('/saas/contact', [\App\Http\Controllers\Saas\MarketingController::class, 'contact'])->name('saas.contact');
Route::get('/download/app', [\App\Http\Controllers\Saas\MarketingController::class, 'downloadApk'])->name('saas.download.apk');
Route::get('/checkout', [\App\Http\Controllers\Saas\CheckoutController::class, 'show'])->name('saas.checkout');
Route::post('/checkout', [\App\Http\Controllers\Saas\CheckoutController::class, 'store'])->name('saas.checkout.store');
Route::get('/checkout/thanks/{orderNumber}', [\App\Http\Controllers\Saas\CheckoutController::class, 'thanks'])->name('saas.checkout.thanks');
Route::match(['get', 'post'], '/saas/sslcommerz/success', [\App\Http\Controllers\Saas\CheckoutController::class, 'sslSuccess'])->name('saas.sslcommerz.success');
Route::match(['get', 'post'], '/saas/sslcommerz/fail', [\App\Http\Controllers\Saas\CheckoutController::class, 'sslFail'])->name('saas.sslcommerz.fail');
Route::match(['get', 'post'], '/saas/sslcommerz/cancel', [\App\Http\Controllers\Saas\CheckoutController::class, 'sslCancel'])->name('saas.sslcommerz.cancel');
Route::post('/saas/sslcommerz/ipn', [\App\Http\Controllers\Saas\CheckoutController::class, 'sslIpn'])->name('saas.sslcommerz.ipn');

/*
|--------------------------------------------------------------------------
| Permanent public frontend demos: /demo/1 … /demo/4 (no login)
|--------------------------------------------------------------------------
*/
Route::get('/demo/{theme}', [\App\Http\Controllers\Platform\DemoController::class, 'launch'])
    ->where('theme', '[1-4]')
    ->name('public.demo');
Route::get('/demo-school/metadata', [\App\Http\Controllers\Platform\DemoMetadataController::class, 'show'])
    ->name('public.demo.metadata');
Route::post('/demo/cleanup', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'demoCleanup'])
    ->name('demo.cleanup');

/*
|--------------------------------------------------------------------------
| School on sub-link: /s/{slug}/...  (XAMPP-friendly path tenancy)
|--------------------------------------------------------------------------
*/
Route::prefix('s/{schoolSlug}')
    ->where(['schoolSlug' => '[A-Za-z0-9\-]+'])
    ->middleware([\App\Http\Middleware\BindSchoolFromPath::class])
    ->name('tenant.')
    ->group(function () {
        Route::get('/', [SiteController::class, 'home'])->name('home');
        require base_path('routes/school_site.php');

        Route::middleware('guest')->group(function () {
            Route::get('/admin', fn () => redirect('/login', 302))->name('login');
            Route::post('/admin', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store'])->name('login.store');
            Route::get('/login', fn () => redirect('/login', 302));
            Route::get('/student-login', fn () => redirect('/login', 302))->name('portal.login');
            Route::post('/student-login', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store'])->name('portal.login.store');
        });
    });

Route::prefix('platform')->name('platform.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', fn () => redirect('/login', 302))->name('login');
        Route::post('/login', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store'])->name('login.store');
    });
    Route::post('/logout', [\App\Http\Controllers\Platform\AuthController::class, 'destroy'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'super_admin'])->group(function () {
        Route::get('/', \App\Http\Controllers\Platform\DashboardController::class)->name('dashboard');
        Route::get('/packages', [\App\Http\Controllers\Platform\PackageController::class, 'index'])->name('packages.index');
        Route::post('/packages', [\App\Http\Controllers\Platform\PackageController::class, 'store'])->name('packages.store');
        Route::put('/packages/{package}', [\App\Http\Controllers\Platform\PackageController::class, 'update'])->name('packages.update');
        Route::delete('/packages/{package}', [\App\Http\Controllers\Platform\PackageController::class, 'destroy'])->name('packages.destroy');
        Route::get('/schools', [\App\Http\Controllers\Platform\SchoolController::class, 'index'])->name('schools.index');
        Route::put('/schools/{school}', [\App\Http\Controllers\Platform\SchoolController::class, 'update'])->name('schools.update');
        Route::post('/schools/{school}/status', [\App\Http\Controllers\Platform\SchoolController::class, 'updateStatus'])->name('schools.status');
        Route::post('/schools/bulk-status', [\App\Http\Controllers\Platform\SchoolController::class, 'bulkStatus'])->name('schools.bulk-status');
        Route::post('/schools/toggle-demo-login', [\App\Http\Controllers\Platform\SchoolController::class, 'toggleDemoLogin'])->name('schools.toggle-demo-login');
        Route::post('/schools/bulk-demo', [\App\Http\Controllers\Platform\SchoolController::class, 'bulkDemo'])->name('schools.bulk-demo');
        Route::post('/schools/{school}/impersonate', [\App\Http\Controllers\Platform\SchoolController::class, 'impersonate'])->name('schools.impersonate');
        Route::get('/orders', [\App\Http\Controllers\Platform\OrderController::class, 'index'])->name('orders.index');
        Route::post('/orders/{order}/approve', [\App\Http\Controllers\Platform\OrderController::class, 'approve'])->name('orders.approve');
        Route::post('/orders/{order}/reject', [\App\Http\Controllers\Platform\OrderController::class, 'reject'])->name('orders.reject');
        Route::get('/billing', [\App\Http\Controllers\Platform\BillingSettingsController::class, 'edit'])->name('billing');
        Route::post('/billing', [\App\Http\Controllers\Platform\BillingSettingsController::class, 'update'])->name('billing.update');
        Route::post('/billing/toggle', [\App\Http\Controllers\Platform\BillingSettingsController::class, 'toggle'])->name('billing.toggle');
        Route::post('/billing/sms', [\App\Http\Controllers\Platform\BillingSettingsController::class, 'updateSms'])->name('billing.sms');
        Route::post('/billing/sms/test', [\App\Http\Controllers\Platform\BillingSettingsController::class, 'testSms'])->name('billing.sms.test');
        Route::get('/demos', [\App\Http\Controllers\Platform\DemoController::class, 'index'])->name('demos');
        Route::get('/frontend', [\App\Http\Controllers\Platform\FrontendController::class, 'edit'])->name('frontend');
        Route::post('/frontend', [\App\Http\Controllers\Platform\FrontendController::class, 'update'])->name('frontend.update');
        Route::post('/frontend/credentials', [\App\Http\Controllers\Platform\FrontendController::class, 'updateCredentials'])->name('frontend.credentials');
    });
});

/*
|--------------------------------------------------------------------------
| School website on subdomain / custom domain (root paths, requires tenant)
|--------------------------------------------------------------------------
*/
Route::middleware([\App\Http\Middleware\EnsureSchoolTenant::class])
    ->name('site.')
    ->group(base_path('routes/school_site.php'));

// Payment gateway callbacks: no session/CSRF, the result is always re-checked with the gateway.
Route::match(['get', 'post'], '/saas/pay/{orderNumber}/{result}', [\App\Http\Controllers\Saas\CheckoutController::class, 'gatewayReturn'])
    ->where('result', 'success|fail|cancel')->withoutMiddleware('web')->name('saas.pay.return');
Route::match(['get', 'post'], '/saas/pay/ipn/{gateway}', [\App\Http\Controllers\Saas\CheckoutController::class, 'gatewayIpn'])
    ->withoutMiddleware('web')->middleware('throttle:60,1')->name('saas.pay.ipn');
Route::match(['get', 'post'], '/pay/return/{tranId}/{result}', [OnlinePaymentController::class, 'return'])
    ->where('result', 'success|fail|cancel')->withoutMiddleware('web')->name('payments.return');
Route::match(['get', 'post'], '/pay/ipn/{gateway}', [OnlinePaymentController::class, 'ipn'])
    ->withoutMiddleware('web')->middleware('throttle:60,1')->name('payments.ipn');
Route::get('/pay/done/{tranId}', [OnlinePaymentController::class, 'done'])->name('payments.done');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::post('/login/demo-admin', [AuthenticatedSessionController::class, 'demoAdmin'])->name('login.demo.admin');
    Route::post('/login/demo-student', [AuthenticatedSessionController::class, 'demoStudent'])->name('login.demo.student');

    // Legacy login routes redirected (302) to unified /login
    Route::get('/admin', fn () => redirect('/login', 302));
    Route::post('/admin', [AuthenticatedSessionController::class, 'store']);
    Route::get('/student-login', fn () => redirect('/login', 302))->name('portal.login');
    Route::post('/student-login', [AuthenticatedSessionController::class, 'store'])->name('portal.login.store');

    // Staff Android / PWA app login (QR + password)
    Route::get('/app', [MobileAuthController::class, 'showLogin'])->name('mobile.login');
    Route::get('/mobile/login', [MobileAuthController::class, 'showLogin']);
    Route::post('/mobile/login/qr', [MobileAuthController::class, 'consume'])
        ->middleware('throttle:12,1')
        ->name('mobile.login.qr');

    // Student / parent Android / PWA app login
    Route::get('/student-app', [MobileAuthController::class, 'showStudentLogin'])->name('mobile.student.login');
    Route::post('/student-app/login/qr', [MobileAuthController::class, 'consumeStudent'])
        ->middleware('throttle:12,1')
        ->name('mobile.student.login.qr');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Authenticated admin panel
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/app-qr', [MobileAuthController::class, 'page'])
        ->middleware('staff')
        ->name('mobile.qr.page');
    Route::post('/mobile/qr', [MobileAuthController::class, 'issue'])
        ->middleware(['staff', 'throttle:20,1'])
        ->name('mobile.qr');

    Route::middleware('portal')->prefix('portal')->group(function () {
        Route::get('/', [PortalController::class, 'dashboard'])->name('portal');
        Route::get('/profile', [PortalController::class, 'profile'])->name('portal.profile');
        Route::post('/profile', [PortalController::class, 'updateProfile'])->name('portal.profile.update');
        Route::get('/app-qr', [MobileAuthController::class, 'studentPage'])->name('portal.app-qr');
        Route::post('/app-qr/generate', [MobileAuthController::class, 'issueStudent'])
            ->middleware('throttle:20,1')
            ->name('portal.app-qr.generate');
        Route::get('/notices', [PortalController::class, 'notices'])->name('portal.notices');
        Route::get('/notices/{notice}', [PortalController::class, 'noticeShow'])->whereNumber('notice')->name('portal.notices.show');
        Route::get('/leave', [PortalController::class, 'leave'])->name('portal.leave');
        Route::get('/routine', [PortalController::class, 'routine'])->name('portal.routine');
        Route::get('/attendance', [PortalController::class, 'attendance'])->name('portal.attendance');
        Route::get('/attendance-call/pending', [PortalController::class, 'pendingAttendanceCall'])->name('portal.attendance-call.pending');
        Route::post('/fcm/register', [\App\Http\Controllers\FcmTokenController::class, 'register'])->name('portal.fcm.register');
        Route::post('/fcm/revoke', [\App\Http\Controllers\FcmTokenController::class, 'revoke'])->name('portal.fcm.revoke');
        Route::post('/fcm/call-action', [\App\Http\Controllers\FcmTokenController::class, 'logCallAction'])->name('portal.fcm.call-action');
        Route::get('/live-class', [PortalController::class, 'liveClass'])->name('portal.live');
        Route::get('/daily-attendance', [PortalController::class, 'dailyAttendance'])->name('portal.daily-attendance');
        Route::get('/results', [PortalController::class, 'results'])->name('portal.results');
        Route::get('/class-tests', [PortalController::class, 'classTests'])->name('portal.class-tests');
        Route::get('/online-exams', [PortalOnlineExamController::class, 'index'])->name('portal.online-exams');
        Route::get('/online-exams/{onlineExam}', [PortalOnlineExamController::class, 'show'])->whereNumber('onlineExam')->name('portal.online-exams.show');
        Route::post('/online-exams/{onlineExam}/start', [PortalOnlineExamController::class, 'start'])->whereNumber('onlineExam')->name('portal.online-exams.start');
        Route::post('/online-exams/{onlineExam}/submit', [PortalOnlineExamController::class, 'submit'])->whereNumber('onlineExam')->name('portal.online-exams.submit');
        Route::get('/assignments', [PortalController::class, 'assignments'])->name('portal.assignments');
        Route::get('/diary', [PortalController::class, 'diary'])->name('portal.diary');
        Route::get('/activity', [PortalController::class, 'activity'])->name('portal.activity');
        Route::get('/downloads', [PortalController::class, 'downloads'])->name('portal.downloads');
        Route::get('/id-card', [PortalController::class, 'idCard'])->name('portal.id-card');
        Route::get('/student-id-card', [PortalController::class, 'studentIdCard'])->name('portal.student-id-card');
        Route::get('/live-chat', [LiveChatController::class, 'index'])->name('portal.live-chat');
        Route::get('/live-chat/state', [LiveChatController::class, 'state'])->name('portal.live-chat.state');
        Route::get('/live-chat/poll', [LiveChatController::class, 'poll'])->name('portal.live-chat.poll');
        Route::post('/live-chat/send', [LiveChatController::class, 'send'])->middleware('throttle:60,1')->name('portal.live-chat.send');
        Route::post('/live-chat/read', [LiveChatController::class, 'read'])->name('portal.live-chat.read');
        Route::post('/live-chat/typing', [LiveChatController::class, 'typing'])->name('portal.live-chat.typing');
        Route::get('/admit-card/{exam}', [PortalController::class, 'admitCard'])->whereNumber('exam')->name('portal.admit-card');
        Route::get('/accounts', [PortalController::class, 'accounts'])->name('portal.accounts');
        Route::get('/inventory', [PortalController::class, 'inventory'])->name('portal.inventory');
        Route::get('/student-file.pdf', [PortalController::class, 'studentFile'])->name('portal.student-file');
        Route::post('/leaves', [StudentLeaveController::class, 'store'])->name('portal.leaves.store');
        Route::get('/leaves/{leave}/attachment', [StudentLeaveController::class, 'attachment'])->whereNumber('leave')->name('portal.leaves.attachment');
        Route::post('/pay', [OnlinePaymentController::class, 'pay'])->middleware('throttle:20,1')->name('portal.pay');
    });

    Route::get('/leaves/students/{leave}/attachment', [StudentLeaveController::class, 'attachment'])->whereNumber('leave')->name('leaves.students.attachment');

    Route::post('/branches/switch', [BranchController::class, 'switch'])->middleware('staff')->name('branches.switch');

    Route::middleware(['staff', 'permission'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/analytics', AnalyticsController::class)->name('analytics');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('/entries', [EntryController::class, 'index'])->name('entries.index');
    Route::post('/entries', [EntryController::class, 'store'])->name('entries.store');
    Route::put('/entries/{entry}', [EntryController::class, 'update'])->whereNumber('entry')->name('entries.update');
    Route::delete('/entries/{entry}', [EntryController::class, 'destroy'])->whereNumber('entry')->name('entries.destroy');

    // Students: admin, teacher and accountant can look; only administrators change data.
    Route::middleware(['role:admin,teacher,accountant'])->group(function () {
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/{student}', [StudentController::class, 'show'])->whereNumber('student')->name('students.show');
        Route::get('/print/students/{student}/file', [StudentController::class, 'printFile'])->whereNumber('student')->name('print.student-file');
        Route::get('/print/students/{student}/file.pdf', [StudentController::class, 'downloadFile'])->whereNumber('student')->name('print.student-file.pdf');
        Route::get('/students/{student}/documents/{document}', [StudentDocumentController::class, 'show'])
            ->whereNumber(['student', 'document'])->name('students.documents.show');
    });

    // Administrators only: school setup, student changes, site settings and user management.
    Route::middleware(['admin'])->group(function () {
        Route::get('/seo', [SeoController::class, 'index'])->name('seo');
        Route::post('/seo', [SeoController::class, 'update'])->name('seo.update');
        Route::post('/seo/sitemap', [SeoController::class, 'sitemap'])->name('seo.sitemap');
        Route::post('/seo/verification', [SeoController::class, 'verification'])->name('seo.verification');
        Route::get('/website/theme', [FrontendThemeController::class, 'edit'])->name('website.theme');
        Route::post('/website/theme', [FrontendThemeController::class, 'update'])->name('website.theme.update');
        Route::get('/website/theme-2', [FrontendThemeController::class, 'themeTwo'])->name('website.theme-2');
        Route::post('/website/theme-2', [FrontendThemeController::class, 'updateThemeTwo'])->name('website.theme-2.update');
        Route::get('/website/theme-3', [FrontendThemeController::class, 'themeThree'])->name('website.theme-3');
        Route::post('/website/theme-3', [FrontendThemeController::class, 'updateThemeThree'])->name('website.theme-3.update');
        Route::get('/website/theme-4', [FrontendThemeController::class, 'themeFour'])->name('website.theme-4');
        Route::post('/website/theme-4', [FrontendThemeController::class, 'updateThemeFour'])->name('website.theme-4.update');
        Route::get('/website/settings', [WebsiteSettingsController::class, 'edit'])->name('website.settings');
        Route::post('/website/settings', [WebsiteSettingsController::class, 'update'])->name('website.settings.update');
        Route::get('/settings/general', [SettingsController::class, 'edit'])->name('settings.general');
        Route::post('/settings/general', [SettingsController::class, 'update'])->name('settings.general.update');
        Route::get('/settings/domain', [\App\Http\Controllers\SchoolDomainController::class, 'edit'])->name('settings.domain');
        Route::post('/settings/domain', [\App\Http\Controllers\SchoolDomainController::class, 'update'])->name('settings.domain.update');
        Route::post('/settings/domain/verify', [\App\Http\Controllers\SchoolDomainController::class, 'verify'])->name('settings.domain.verify');

        Route::get('/support', [SupportDeskController::class, 'index'])->name('support.index');
        Route::post('/support', [SupportDeskController::class, 'store'])->name('support.store');
        Route::get('/support/{id}', [SupportDeskController::class, 'show'])->name('support.show');
        Route::post('/support/{id}/reply', [SupportDeskController::class, 'reply'])->name('support.reply');
        Route::post('/support/{id}/close', [SupportDeskController::class, 'close'])->name('support.close');
        Route::get('/settings/marksheet', [SettingsController::class, 'marksheet'])->name('settings.marksheet');
        Route::post('/settings/marksheet', [SettingsController::class, 'updateMarksheet'])->name('settings.marksheet.update');
        Route::get('/settings/testimonial', [SettingsController::class, 'testimonial'])->name('settings.testimonial');
        Route::get('/settings/certificate', [SettingsController::class, 'certificate'])->name('settings.certificate');
        Route::post('/settings/certificate', [SettingsController::class, 'updateCertificate'])->name('settings.certificate.update');
        Route::get('/settings/admit-card', [SettingsController::class, 'admitCard'])->name('settings.admit-card');
        Route::post('/settings/admit-card', [SettingsController::class, 'updateAdmitCard'])->name('settings.admit-card.update');
        Route::get('/settings/id-card', [SettingsController::class, 'idCard'])->name('settings.id-card');
        Route::post('/settings/id-card', [SettingsController::class, 'updateIdCard'])->name('settings.id-card.update');
        Route::get('/settings/payments', [PaymentSettingsController::class, 'edit'])->name('settings.payments');
        Route::post('/settings/payments', [PaymentSettingsController::class, 'update'])->name('settings.payments.update');
        Route::post('/settings/payments/toggle', [PaymentSettingsController::class, 'toggle'])->name('settings.payments.toggle');
        Route::get('/sms/settings', [SmsSettingsController::class, 'edit'])->name('sms.settings');
        Route::post('/sms/settings', [SmsSettingsController::class, 'update'])->name('sms.settings.update');
        Route::post('/sms/settings/test', [SmsSettingsController::class, 'test'])->name('sms.settings.test');
        Route::post('/sms/settings/toggle', [SmsSettingsController::class, 'toggle'])->name('sms.settings.toggle');
        Route::get('/settings/attendance-device', [AttendanceDeviceController::class, 'edit'])->name('settings.attendance-device');
        Route::post('/settings/attendance-device', [AttendanceDeviceController::class, 'update'])->name('settings.attendance-device.update');
        Route::get('/settings/zoom', [ZoomSettingsController::class, 'edit'])->name('settings.zoom');
        Route::post('/settings/zoom', [ZoomSettingsController::class, 'update'])->name('settings.zoom.update');
        Route::post('/settings/zoom/test', [ZoomSettingsController::class, 'test'])->name('settings.zoom.test');

        Route::get('/academics', [AcademicsController::class, 'index'])->name('academics.index');
        Route::post('/academics/{type}', [AcademicsController::class, 'store'])->name('academics.store');
        Route::put('/academics/{type}/{id}', [AcademicsController::class, 'update'])->whereNumber('id')->name('academics.update');
        Route::delete('/academics/{type}/{id}', [AcademicsController::class, 'destroy'])->whereNumber('id')->name('academics.destroy');

        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::get('/students/next-roll', [StudentController::class, 'nextRoll'])->name('students.next-roll');
        Route::post('/students', [StudentController::class, 'store'])->name('students.store');
        Route::get('/students/bulk-admission/sample', [StudentController::class, 'bulkAdmissionSample'])->name('students.bulk-admission.sample');
        Route::post('/students/bulk-admission', [StudentController::class, 'bulkAdmission'])->name('students.bulk-admission');
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->whereNumber('student')->name('students.edit');
        Route::put('/students/{student}', [StudentController::class, 'update'])->whereNumber('student')->name('students.update');
        Route::delete('/students/{student}', [StudentController::class, 'destroy'])->whereNumber('student')->name('students.destroy');
        Route::post('/students/bulk-delete', [StudentController::class, 'bulkDestroy'])->name('students.bulk-destroy');
        Route::post('/students/{student}/documents', [StudentDocumentController::class, 'store'])->whereNumber('student')->name('students.documents.store');
        Route::delete('/students/{student}/documents/{document}', [StudentDocumentController::class, 'destroy'])
            ->whereNumber(['student', 'document'])->name('students.documents.destroy');

        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('/staff/{user}', [StaffController::class, 'update'])->whereNumber('user')->name('staff.update');
        Route::delete('/staff/{user}', [StaffController::class, 'destroy'])->whereNumber('user')->name('staff.destroy');

        Route::get('/results/control', [HubController::class, 'results'])->name('results.control');
        Route::get('/control', [HubController::class, 'control'])->name('control');
        Route::get('/points', [PointController::class, 'index'])->name('points.index');
        Route::put('/points', [PointController::class, 'update'])->name('points.update');
        Route::get('/registration', [RegistrationController::class, 'index'])->name('registration.index');
        Route::get('/admissions/temp', TempAdmissionController::class)->name('admissions.temp');
        Route::get('/cards', [CardController::class, 'index'])->name('cards.index');
        Route::get('/cards/validity', [CardController::class, 'validity'])->name('cards.validity');
        Route::post('/cards/validity', [CardController::class, 'updateValidity'])->name('cards.validity.update');
        Route::get('/push', [PushController::class, 'index'])->name('push.index');
        Route::post('/push', [PushController::class, 'store'])->name('push.store');

        Route::get('/admissions', [AdmissionController::class, 'index'])->name('admissions.index');
        Route::get('/admissions/{admission}', [AdmissionController::class, 'show'])->whereNumber('admission')->name('admissions.show');
        Route::get('/admissions/{admission}/edit', [AdmissionController::class, 'edit'])->whereNumber('admission')->name('admissions.edit');
        Route::put('/admissions/{admission}', [AdmissionController::class, 'update'])->whereNumber('admission')->name('admissions.update');
        Route::post('/admissions/{admission}/approve', [AdmissionController::class, 'approve'])->whereNumber('admission')->name('admissions.approve');
        Route::post('/admissions/{admission}/reject', [AdmissionController::class, 'reject'])->whereNumber('admission')->name('admissions.reject');
        Route::post('/admissions/{admission}/list', [AdmissionController::class, 'listStatus'])->whereNumber('admission')->name('admissions.list');
        Route::post('/admissions/{admission}/pay', [AdmissionController::class, 'payFee'])->whereNumber('admission')->name('admissions.pay');
        Route::post('/admissions/{admission}/cancel', [AdmissionController::class, 'cancel'])->whereNumber('admission')->name('admissions.cancel');
        Route::delete('/admissions/{admission}', [AdmissionController::class, 'destroy'])->whereNumber('admission')->name('admissions.destroy');
        Route::post('/admissions/blast', [AdmissionController::class, 'blast'])->name('admissions.blast');

        Route::get('/leaves/students', [StudentLeaveController::class, 'index'])->name('leaves.students');
        Route::post('/leaves/students', [StudentLeaveController::class, 'store'])->name('leaves.students.store');
        Route::post('/leaves/students/{leave}/decide', [StudentLeaveController::class, 'decide'])->whereNumber('leave')->name('leaves.students.decide');

        Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
        Route::post('/backup', [BackupController::class, 'store'])->name('backup.store');
        Route::get('/backup/{backup}/download', [BackupController::class, 'download'])->whereNumber('backup')->name('backup.download');

        Route::get('/media', [MediaController::class, 'index'])->name('media.index');
        Route::delete('/media', [MediaController::class, 'destroy'])->name('media.destroy');
        Route::post('/media/bulk-delete', [MediaController::class, 'destroyMany'])->name('media.bulk-delete');

        Route::get('/storage/cleanup', [StorageCleanupController::class, 'index'])->name('storage.cleanup');
        Route::post('/storage/cleanup', [StorageCleanupController::class, 'clean'])->name('storage.cleanup.run');

        Route::get('/tools/id-roll', [IdRollController::class, 'index'])->name('tools.id-roll');
        Route::post('/tools/id-roll', [IdRollController::class, 'generate'])->name('tools.id-roll.generate');

        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::put('/branches/{branch}', [BranchController::class, 'update'])->whereNumber('branch')->name('branches.update');
        Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->whereNumber('branch')->name('branches.destroy');
        Route::post('/branches/assign', [BranchController::class, 'assign'])->name('branches.assign');

        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->whereNumber('role')->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->whereNumber('role')->name('roles.destroy');

        Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
        Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');

        Route::post('/students/{student}/portal', [StudentController::class, 'createPortal'])->whereNumber('student')->name('students.portal');
        Route::get('/student-logins', [StudentLoginController::class, 'index'])->name('student-logins.index');
        Route::post('/student-logins', [StudentLoginController::class, 'generate'])->name('student-logins.generate');
        Route::get('/student-logins/print', [StudentLoginController::class, 'print'])->name('student-logins.print');

        Route::get('/documents', [DocumentTemplateController::class, 'index'])->name('documents.index');
        Route::get('/documents/create', [DocumentTemplateController::class, 'create'])->name('documents.create');
        Route::post('/documents', [DocumentTemplateController::class, 'store'])->name('documents.store');
        Route::get('/documents/generate', [DocumentTemplateController::class, 'generate'])->name('documents.generate');
        Route::get('/documents/print', [DocumentTemplateController::class, 'print'])->name('documents.print');
        Route::get('/documents/{document}/edit', [DocumentTemplateController::class, 'edit'])->whereNumber('document')->name('documents.edit');
        Route::put('/documents/{document}', [DocumentTemplateController::class, 'update'])->whereNumber('document')->name('documents.update');
        Route::post('/documents/{document}/background', [DocumentTemplateController::class, 'uploadBackground'])->whereNumber('document')->name('documents.background');
        Route::delete('/documents/{document}', [DocumentTemplateController::class, 'destroy'])->whereNumber('document')->name('documents.destroy');

        Route::get('/print', [PrintController::class, 'picker'])->name('print.picker');
        Route::get('/print/testimonials', [PrintController::class, 'testimonials'])->name('print.testimonials');
        Route::get('/print/marksheets', [PrintController::class, 'marksheets'])->name('print.marksheets');
        Route::get('/print/id-cards', [PrintController::class, 'idCards'])->name('print.id-cards');
        Route::get('/print/teacher-cards', [PrintController::class, 'teacherCards'])->name('print.teacher-cards');
        Route::get('/print/pass-certificates', [PrintController::class, 'passCertificates'])->name('print.pass-certificates');
        Route::get('/print/certificates-batch', [PrintController::class, 'certificatesBatch'])->name('print.certificates-batch');
        Route::get('/print/certificates/{student}', [PrintController::class, 'certificate'])->whereNumber('student')->name('print.certificate');
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::get('/payroll/sheet', [PayrollController::class, 'sheet'])->name('payroll.sheet');
        Route::get('/payroll/slips', [PayrollController::class, 'slips'])->name('payroll.slips');
        Route::post('/payroll/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
        Route::post('/payroll/pay-all', [PayrollController::class, 'payAll'])->name('payroll.pay-all');
        Route::put('/payroll/{payroll}', [PayrollController::class, 'update'])->whereNumber('payroll')->name('payroll.update');
        Route::post('/payroll/{payroll}/pay', [PayrollController::class, 'pay'])->whereNumber('payroll')->name('payroll.pay');
    });

    Route::middleware(['role:admin,teacher'])->group(function () {
        Route::get('/teacher', TeacherDeskController::class)->name('teacher');
        Route::get('/seat-plan', SeatPlanController::class)->name('seat-plan');
        Route::get('/admit-cards', AdmitCardController::class)->name('admit-cards');
        Route::get('/registration-cards', [RegistrationCardController::class, 'index'])->name('registration-cards');
        Route::get('/print/registration-cards', [RegistrationCardController::class, 'print'])->name('print.registration-cards');
        Route::get('/class-tests', [ClassTestController::class, 'index'])->name('class-tests.index');
        Route::post('/class-tests', [ClassTestController::class, 'store'])->name('class-tests.store');
        Route::put('/class-tests/{classTest}', [ClassTestController::class, 'update'])->whereNumber('classTest')->name('class-tests.update');
        Route::delete('/class-tests/{classTest}', [ClassTestController::class, 'destroy'])->whereNumber('classTest')->name('class-tests.destroy');
        Route::post('/class-tests/{classTest}/marks', [ClassTestController::class, 'saveMarks'])->whereNumber('classTest')->name('class-tests.marks');
        Route::get('/marks', [MarksController::class, 'index'])->name('marks.index');
        Route::post('/marks', [MarksController::class, 'store'])->name('marks.store');
        Route::get('/results', [ResultController::class, 'index'])->name('results.index');
        Route::get('/results/sheet', [ResultController::class, 'sheetPicker'])->name('results.sheet');
        Route::get('/results/{exam}/sheet', [ResultController::class, 'sheet'])->whereNumber('exam')->name('results.sheet.print');
        Route::get('/results/{exam}/sheet.pdf', [ResultController::class, 'sheetPdf'])->whereNumber('exam')->name('results.sheet.pdf');
        Route::get('/results/{exam}/merit', [ResultController::class, 'merit'])->whereNumber('exam')->name('results.merit');
        Route::get('/results/{exam}/{student}', [ResultController::class, 'show'])->whereNumber(['exam', 'student'])->name('results.show');
        Route::get('/print/admit-cards/{exam}', [PrintController::class, 'admitCards'])->whereNumber('exam')->name('print.admit-cards');
        Route::get('/print/seat-plan/{exam}', [PrintController::class, 'seatPlan'])->whereNumber('exam')->name('print.seat-plan');
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::post('/attendance/scan', [AttendanceController::class, 'scan'])->name('attendance.scan');
        Route::post('/attendance/settings', [AttendanceController::class, 'settings'])->name('attendance.settings');
        Route::post('/attendance/close-day', [AttendanceController::class, 'closeDay'])->name('attendance.close-day');
        Route::post('/attendance/simulate-device', [AttendanceController::class, 'simulateDevice'])->name('attendance.simulate-device');
        Route::get('/timetable', TimetableController::class)->name('timetable');
        Route::get('/live-class', [LiveClassController::class, 'index'])->name('live-class.index');
        Route::post('/live-class', [LiveClassController::class, 'store'])->name('live-class.store');
        Route::delete('/live-class/{liveClass}', [LiveClassController::class, 'destroy'])->whereNumber('liveClass')->name('live-class.destroy');
        Route::get('/online-exams', [OnlineExamController::class, 'index'])->name('online-exams.index');
        Route::get('/online-exams/create', [OnlineExamController::class, 'create'])->name('online-exams.create');
        Route::post('/online-exams', [OnlineExamController::class, 'store'])->name('online-exams.store');
        Route::get('/online-exams/{onlineExam}', [OnlineExamController::class, 'show'])->whereNumber('onlineExam')->name('online-exams.show');
        Route::get('/online-exams/{onlineExam}/edit', [OnlineExamController::class, 'edit'])->whereNumber('onlineExam')->name('online-exams.edit');
        Route::put('/online-exams/{onlineExam}', [OnlineExamController::class, 'update'])->whereNumber('onlineExam')->name('online-exams.update');
        Route::delete('/online-exams/{onlineExam}', [OnlineExamController::class, 'destroy'])->whereNumber('onlineExam')->name('online-exams.destroy');
        Route::get('/question-bank', [QuestionBankController::class, 'index'])->name('question-bank.index');
        Route::post('/question-bank', [QuestionBankController::class, 'store'])->name('question-bank.store');
        Route::put('/question-bank/{question}', [QuestionBankController::class, 'update'])->whereNumber('question')->name('question-bank.update');
        Route::delete('/question-bank/{question}', [QuestionBankController::class, 'destroy'])->whereNumber('question')->name('question-bank.destroy');
        Route::post('/question-bank/bulk-delete', [QuestionBankController::class, 'bulkDestroy'])->name('question-bank.bulk-destroy');
        Route::post('/question-bank/import/bangladesh', [QuestionBankController::class, 'importBangladesh'])->name('question-bank.import-bd');
        Route::post('/question-bank/import/csv', [QuestionBankController::class, 'importCsv'])->name('question-bank.import-csv');
        Route::get('/question-bank/sample', [QuestionBankController::class, 'sample'])->name('question-bank.sample');
        Route::get('/question-bank/export', [QuestionBankController::class, 'export'])->name('question-bank.export');
        Route::post('/question-bank/groups', [QuestionBankController::class, 'storeGroup'])->name('question-bank.groups.store');
        Route::delete('/question-bank/groups/{group}', [QuestionBankController::class, 'destroyGroup'])->whereNumber('group')->name('question-bank.groups.destroy');

        Route::get('/question-papers', [QuestionPaperController::class, 'index'])->name('question-papers.index');
        Route::get('/question-papers/create', [QuestionPaperController::class, 'create'])->name('question-papers.create');
        Route::post('/question-papers', [QuestionPaperController::class, 'store'])->name('question-papers.store');
        Route::delete('/question-papers/{paper}', [QuestionPaperController::class, 'destroy'])->whereNumber('paper')->name('question-papers.destroy');
        Route::get('/print/question-papers/{paper}', [QuestionPaperController::class, 'print'])->whereNumber('paper')->name('question-papers.print');
    });

    Route::middleware(['role:admin,accountant'])->group(function () {
        Route::get('/fees', [FeeController::class, 'index'])->name('fees.index');
        Route::get('/donations', [DonationController::class, 'index'])->name('donations.index');
        Route::post('/fees', [FeeController::class, 'store'])->name('fees.store');
        Route::post('/fees/generate-monthly', [FeeController::class, 'generateMonthly'])->name('fees.generate-monthly');
        Route::post('/fees/exam-fees', [FeeController::class, 'saveExamFees'])->name('fees.exam-fees');
        Route::post('/fees/{invoice}/pay', [FeeController::class, 'pay'])->whereNumber('invoice')->name('fees.pay');
        Route::post('/fees/bulk-collect', [FeeController::class, 'bulkCollect'])->name('fees.bulk-collect');
        Route::post('/fees/bulk-delete', [FeeController::class, 'bulkDelete'])->name('fees.bulk-delete');
        Route::post('/fees/{invoice}/restore', [FeeController::class, 'restore'])->whereNumber('invoice')->name('fees.restore');
        Route::get('/print/receipts/bulk', [FeeController::class, 'bulkReceipts'])->name('print.receipts.bulk');
        Route::get('/dues', [DueController::class, 'index'])->name('dues.index');
        Route::post('/dues/sms', [DueController::class, 'sms'])->name('dues.sms');
        Route::get('/print/receipts/{invoice}', [PrintController::class, 'receipt'])->whereNumber('invoice')->name('print.receipt');
        Route::get('/accounts', AccountsController::class)->name('accounts');
        Route::get('/reports/activity', [ActivityReportController::class, 'index'])->name('reports.activity');
        Route::get('/reports/activity/pdf', [ActivityReportController::class, 'pdf'])->name('reports.activity.pdf');

        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/masters', [InventoryController::class, 'masters'])->name('inventory.masters');
        Route::post('/inventory/items', [InventoryController::class, 'storeItem'])->name('inventory.items.store');
        Route::put('/inventory/items/{item}', [InventoryController::class, 'updateItem'])->whereNumber('item')->name('inventory.items.update');
        Route::delete('/inventory/items/{item}', [InventoryController::class, 'destroyItem'])->whereNumber('item')->name('inventory.items.destroy');
        Route::post('/inventory/suppliers', [InventoryController::class, 'storeSupplier'])->name('inventory.suppliers.store');
        Route::put('/inventory/suppliers/{supplier}', [InventoryController::class, 'updateSupplier'])->whereNumber('supplier')->name('inventory.suppliers.update');
        Route::delete('/inventory/suppliers/{supplier}', [InventoryController::class, 'destroySupplier'])->whereNumber('supplier')->name('inventory.suppliers.destroy');
        Route::post('/inventory/warehouses', [InventoryController::class, 'storeWarehouse'])->name('inventory.warehouses.store');
        Route::put('/inventory/warehouses/{warehouse}', [InventoryController::class, 'updateWarehouse'])->whereNumber('warehouse')->name('inventory.warehouses.update');
        Route::delete('/inventory/warehouses/{warehouse}', [InventoryController::class, 'destroyWarehouse'])->whereNumber('warehouse')->name('inventory.warehouses.destroy');
        Route::post('/inventory/funds', [InventoryController::class, 'storeFund'])->name('inventory.funds.store');
        Route::put('/inventory/funds/{fund}', [InventoryController::class, 'updateFund'])->whereNumber('fund')->name('inventory.funds.update');
        Route::post('/inventory/funds/{fund}/deposit', [InventoryController::class, 'depositFund'])->whereNumber('fund')->name('inventory.funds.deposit');
        Route::post('/inventory/funds/{fund}/fee-default', [InventoryController::class, 'setFeeCollectionFund'])->whereNumber('fund')->name('inventory.funds.fee-default');

        Route::get('/inventory/expenses', [InventoryExpenseController::class, 'index'])->name('inventory.expenses.index');
        Route::post('/inventory/expenses', [InventoryExpenseController::class, 'store'])->name('inventory.expenses.store');

        Route::get('/inventory/purchases', [InventoryPurchaseController::class, 'index'])->name('inventory.purchases.index');
        Route::post('/inventory/purchases', [InventoryPurchaseController::class, 'store'])->name('inventory.purchases.store');
        Route::get('/inventory/purchases/{purchase}', [InventoryPurchaseController::class, 'show'])->whereNumber('purchase')->name('inventory.purchases.show');
        Route::post('/inventory/purchases/{purchase}/pay', [InventoryPurchaseController::class, 'pay'])->whereNumber('purchase')->name('inventory.purchases.pay');

        Route::get('/inventory/distributions', [InventoryDistributionController::class, 'index'])->name('inventory.distributions.index');
        Route::post('/inventory/distributions', [InventoryDistributionController::class, 'store'])->name('inventory.distributions.store');
    });

    Route::middleware(['role:admin,teacher,accountant,staff'])->group(function () {
        Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
        Route::get('/library/books', [LibraryController::class, 'books'])->name('library.books');
        Route::post('/library/books', [LibraryController::class, 'storeBook'])->name('library.books.store');
        Route::put('/library/books/{book}', [LibraryController::class, 'updateBook'])->whereNumber('book')->name('library.books.update');
        Route::delete('/library/books/{book}', [LibraryController::class, 'destroyBook'])->whereNumber('book')->name('library.books.destroy');
        Route::get('/library/issues', [LibraryController::class, 'issues'])->name('library.issues');
        Route::post('/library/issues', [LibraryController::class, 'storeIssue'])->name('library.issues.store');
        Route::post('/library/issues/{issue}/return', [LibraryController::class, 'returnIssue'])->whereNumber('issue')->name('library.issues.return');

        Route::get('/live-chat', [LiveChatController::class, 'index'])->name('live-chat');
        Route::get('/live-chat/state', [LiveChatController::class, 'state'])->name('live-chat.state');
        Route::get('/live-chat/poll', [LiveChatController::class, 'poll'])->name('live-chat.poll');
        Route::post('/live-chat/send', [LiveChatController::class, 'send'])->middleware('throttle:60,1')->name('live-chat.send');
        Route::post('/live-chat/read', [LiveChatController::class, 'read'])->name('live-chat.read');
        Route::post('/live-chat/typing', [LiveChatController::class, 'typing'])->name('live-chat.typing');
        Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
        Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');
        Route::post('/messages/{message}/read', [MessageController::class, 'read'])->whereNumber('message')->name('messages.read');
        Route::get('/sms', [SmsController::class, 'index'])->name('sms.index');
        Route::post('/sms', [SmsController::class, 'store'])->name('sms.store');
        Route::get('/r/{resource}', [ResourceController::class, 'index'])->name('resources.index');
        Route::post('/r/{resource}', [ResourceController::class, 'store'])->name('resources.store');
        Route::put('/r/{resource}/{id}', [ResourceController::class, 'update'])->whereNumber('id')->name('resources.update');
        Route::delete('/r/{resource}/{id}', [ResourceController::class, 'destroy'])->whereNumber('id')->name('resources.destroy');
    });

    // Offline sync: batch endpoint the browser flushes its IndexedDB queue to.
    Route::post('/sync/push', [SyncController::class, 'push'])->middleware('throttle:60,1')->name('sync.push');
    Route::get('/sync/ping', [SyncController::class, 'ping'])->name('sync.ping');
    });
});
