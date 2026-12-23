<?php

use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AdmitScanController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\IdScanController;
use App\Http\Controllers\OnlinePaymentController;
use App\Http\Controllers\PublicResultController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\VisitorPublicController;
use App\Models\WebPerson;
use Illuminate\Support\Facades\Route;

Route::get('/demo/{page}', [SiteController::class, 'themeDemo'])->where('page', 'about|gallery|president|principal')->name('theme-demo');
Route::get('/t2-message/{message}', [SiteController::class, 'themeMessage'])->whereNumber('message')->name('t2-message');
Route::get('/notice', [SiteController::class, 'notices'])->name('notices');
Route::get('/notice/{notice}', [SiteController::class, 'notice'])->whereNumber('notice')->name('notice');
Route::get('/event', [SiteController::class, 'events'])->name('events');
Route::get('/event/{event}', [SiteController::class, 'event'])->name('event');
Route::get('/teachers', [SiteController::class, 'teachers'])->name('teachers');
Route::get('/teachers/{employee}', [SiteController::class, 'teacher'])->whereNumber('employee')->name('teacher');
Route::get('/office-staff', [SiteController::class, 'staff'])->name('staff');
Route::get('/office-staff/{employee}', [SiteController::class, 'teacher'])->whereNumber('employee')->name('staff.show');
foreach (WebPerson::GROUPS as $group => [, $slug]) {
    Route::get('/'.$slug, [SiteController::class, 'people'])->defaults('group', $group)->name('people.'.$group);
}
Route::get('/bani/{message}', [SiteController::class, 'message'])->name('message');
Route::get('/page/{page}', [SiteController::class, 'page'])->name('page');
Route::get('/courses', [SiteController::class, 'courses'])->name('courses');
Route::get('/photo-gallery', [SiteController::class, 'albums'])->name('albums');
Route::get('/photo-gallery/{album}', [SiteController::class, 'album'])->name('album');
Route::get('/video-gallery', [SiteController::class, 'videos'])->name('videos');
Route::get('/video-gallery/{album}', [SiteController::class, 'videoAlbum'])->name('video-album');
Route::get('/downloads', [SiteController::class, 'downloads'])->name('downloads');
Route::get('/routine', [SiteController::class, 'routine'])->name('routine');
Route::get('/vacation', [SiteController::class, 'holidays'])->name('holidays');
Route::get('/transport', [SiteController::class, 'transport'])->name('transport');
Route::get('/result', [SiteController::class, 'result'])->name('result');
Route::get('/admit-card', [SiteController::class, 'admitCard'])->name('admit-card');
Route::get('/certificate', [SiteController::class, 'certificateLookup'])->name('certificate');
Route::get('/exam-results', [SiteController::class, 'boardResultsPage'])->name('board-results');
Route::get('/important-links', [SiteController::class, 'links'])->name('links');
Route::get('/student', [SiteController::class, 'students'])->name('students');
Route::get('/student/{student}', [SiteController::class, 'student'])->whereNumber('student')->name('student');
Route::get('/student-attendance', [SiteController::class, 'attendance'])->name('attendance');
Route::get('/contact', [SiteController::class, 'contact'])->name('contact');
Route::post('/contact', [SiteController::class, 'sendContact'])->middleware('throttle:5,1')->name('contact.send');
Route::post('/donate', [DonationController::class, 'start'])->middleware('throttle:8,1')->name('donate');
Route::get('/donate/{tranId}', [DonationController::class, 'thanks'])->name('donate.thanks');

Route::get('/apply', [AdmissionController::class, 'apply'])->name('apply');
Route::post('/apply', [AdmissionController::class, 'submit'])->middleware('throttle:8,1')->name('apply.store');
Route::get('/apply/status/{token}', [AdmissionController::class, 'thanks'])->name('apply.status');
Route::post('/apply/status/{token}/pay', [OnlinePaymentController::class, 'admissionPay'])->middleware('throttle:20,1')->name('apply.pay');
Route::get('/apply/status/{token}/print', [AdmissionController::class, 'printForm'])->name('apply.print');
Route::get('/apply/status/{token}/pdf', [AdmissionController::class, 'downloadPdf'])->name('apply.pdf');
Route::get('/results/public', PublicResultController::class)->name('results.public');
Route::get('/admit/{exam}/{uid}', AdmitScanController::class)->whereNumber('exam')->where('uid', '[A-Za-z0-9_-]+')->name('admit.scan');
Route::get('/id/{uid}', IdScanController::class)->where('uid', '[A-Za-z0-9_-]+')->name('id.scan');
Route::get('/visit', [VisitorPublicController::class, 'create'])->name('visit');
Route::post('/visit', [VisitorPublicController::class, 'store'])->middleware('throttle:20,1')->name('visit.store');
