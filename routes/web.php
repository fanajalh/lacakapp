<?php

use App\Http\Controllers\Admin\AlumniController as AdminAlumniController;
use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\EventParticipantController as AdminEventParticipantController;
use App\Http\Controllers\Admin\JobApplicationController as AdminJobApplicationController;
use App\Http\Controllers\Admin\JobVacancyController as AdminJobVacancyController;
use App\Http\Controllers\Admin\LegalSettingController as AdminLegalSettingController;
use App\Http\Controllers\Admin\MajorController as AdminMajorController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\NewsInteractionController as AdminNewsInteractionController;
use App\Http\Controllers\Admin\SchoolController as AdminSchoolController;
use App\Http\Controllers\Admin\SmtpSettingController as AdminSmtpSettingController;
use App\Http\Controllers\Admin\TracerController as AdminTracerController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Alumni\DashboardController as AlumniDashboardController;
use App\Http\Controllers\Alumni\EventController as AlumniEventController;
use App\Http\Controllers\Alumni\JobController as AlumniJobController;
use App\Http\Controllers\Alumni\ProfileController as AlumniProfileController;
use App\Http\Controllers\Alumni\TracerController as AlumniTracerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HrdReviewController;
use App\Http\Controllers\NewsInteractionController;
use App\Http\Controllers\PublicPortalController;
use Illuminate\Support\Facades\Route;

// Publik (Beranda + Halaman Khusus Berita, Lowongan Kerja, Job Fair + Sitemap SEO)
Route::middleware('throttle:public-web')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->middleware('guest.cache')->name('home');
    Route::get('/sitemap.xml', [PublicPortalController::class, 'sitemap'])->name('public.sitemap');
    Route::get('/berita', [PublicPortalController::class, 'newsIndex'])->middleware('guest.cache')->name('public.news.index');
    Route::get('/berita/{slug}', [PublicPortalController::class, 'newsShow'])->name('public.news.show');
    Route::get('/lowongan-kerja', [PublicPortalController::class, 'jobsIndex'])->middleware('guest.cache')->name('public.jobs.index');
    Route::get('/lowongan-kerja/{slug}', [PublicPortalController::class, 'jobsShow'])->name('public.jobs.show');
    Route::get('/job-fair', [PublicPortalController::class, 'jobfairIndex'])->middleware('guest.cache')->name('public.jobfair.index');
    Route::get('/job-fair/{slug}', [PublicPortalController::class, 'jobfairShow'])->name('public.jobfair.show');
    Route::get('/kebijakan-privasi', [PublicPortalController::class, 'privacyPolicy'])->middleware('guest.cache')->name('public.legal.privacy');
    Route::get('/syarat-ketentuan', [PublicPortalController::class, 'termsConditions'])->middleware('guest.cache')->name('public.legal.terms');
});

Route::post('/berita/{slug}/like', [NewsInteractionController::class, 'toggleLike'])->middleware('throttle:30,1')->name('public.news.like');
Route::post('/berita/{slug}/komentar', [NewsInteractionController::class, 'storeComment'])->middleware('throttle:12,1')->name('public.news.comment');
Route::delete('/berita/komentar/{comment}', [NewsInteractionController::class, 'destroyComment'])->middleware('auth')->name('public.news.comment.destroy');

// Portal Review Khusus HRD (Link rahasia per lowongan, tanpa login)
Route::prefix('hrd/lowongan')->name('hrd.review.')->middleware('throttle:30,1')->group(function () {
    Route::get('/{token}', [HrdReviewController::class, 'show'])->name('show');
    Route::patch('/{token}/bulk-status', [HrdReviewController::class, 'bulkUpdateStatus'])->name('bulk-status');
    Route::post('/{token}/reject-remaining', [HrdReviewController::class, 'rejectRemaining'])->name('reject-remaining');
    Route::patch('/{token}/lamaran/{application}/status', [HrdReviewController::class, 'updateStatus'])->name('status');
    Route::get('/{token}/cv/{application}', [HrdReviewController::class, 'viewCv'])->name('cv');
});

// Guest Auth + OTP
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1')->name('login.post');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');

    Route::get('/verify-otp', [AuthController::class, 'showVerifyOtp'])->name('otp.verify.form');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('otp.verify.post');
    Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->middleware('throttle:5,1')->name('otp.resend');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetOtp'])->middleware('throttle:5,1')->name('password.email');

    Route::get('/reset-password', [AuthController::class, 'showResetPassword'])->name('password.reset.form');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Dokumen Terproteksi (CV Lamaran & Resume Alumni — hindari 403 symlink storage)
Route::middleware('auth')->group(function () {
    Route::get('/dokumen/cv/{application}', [DocumentController::class, 'applicationCv'])->name('documents.cv');
    Route::get('/dokumen/resume/{profile}', [DocumentController::class, 'alumniResume'])->name('documents.resume');
});

// Portal Alumni (Role: alumni)
Route::middleware(['auth', 'role:alumni'])->group(function () {
    Route::get('/dashboard', [AlumniDashboardController::class, 'index'])->name('alumni.dashboard');

    Route::get('/profil', [AlumniProfileController::class, 'edit'])->name('alumni.profile.edit');
    Route::post('/profil', [AlumniProfileController::class, 'update'])->name('alumni.profile.update');
    Route::post('/profil/pengalaman', [AlumniProfileController::class, 'storeExperience'])->name('alumni.experiences.store');
    Route::put('/profil/pengalaman/{id}', [AlumniProfileController::class, 'updateExperience'])->name('alumni.experiences.update');
    Route::delete('/profil/pengalaman/{id}', [AlumniProfileController::class, 'destroyExperience'])->name('alumni.experiences.destroy');

    Route::get('/tracer', [AlumniTracerController::class, 'index'])->name('alumni.tracer.index');
    Route::post('/tracer', [AlumniTracerController::class, 'store'])->name('alumni.tracer.store');
    Route::delete('/tracer', [AlumniTracerController::class, 'destroy'])->name('alumni.tracer.destroy');

    Route::get('/lowongan', [AlumniJobController::class, 'index'])->name('alumni.jobs.index');
    Route::get('/lowongan/{slug}', [AlumniJobController::class, 'show'])->name('alumni.jobs.show');
    Route::post('/lowongan/{slug}/lamar', [AlumniJobController::class, 'apply'])->middleware('throttle:15,1')->name('alumni.jobs.apply');
    Route::get('/lamaran', [AlumniJobController::class, 'myApplications'])->name('alumni.applications');
    Route::put('/lamaran/{id}', [AlumniJobController::class, 'updateApplication'])->name('alumni.applications.update');
    Route::delete('/lamaran/{id}', [AlumniJobController::class, 'destroyApplication'])->name('alumni.applications.destroy');

    Route::get('/kegiatan', [AlumniEventController::class, 'index'])->name('alumni.events.index');
    Route::get('/kegiatan-saya', [AlumniEventController::class, 'myEvents'])->name('alumni.events.mine');
    Route::get('/kegiatan-saya/{ticketCode}/tiket', [AlumniEventController::class, 'ticket'])->name('alumni.events.ticket');
    Route::delete('/kegiatan-saya/{id}', [AlumniEventController::class, 'cancelRegistration'])->name('alumni.events.cancel');
    Route::get('/kegiatan/{slug}', [AlumniEventController::class, 'show'])->name('alumni.events.show');
    Route::post('/kegiatan/{slug}/daftar', [AlumniEventController::class, 'register'])->middleware('throttle:15,1')->name('alumni.events.register');
});

// Panel Admin (Role: super_admin & admin_bkk)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super_admin,admin_bkk'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Khusus Super Admin: Manajemen Sekolah & Kebijakan/Ketentuan
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/schools', [AdminSchoolController::class, 'index'])->name('schools.index');
        Route::post('/schools', [AdminSchoolController::class, 'store'])->name('schools.store');
        Route::put('/schools/{school}', [AdminSchoolController::class, 'update'])->name('schools.update');
        Route::delete('/schools/{school}', [AdminSchoolController::class, 'destroy'])->name('schools.destroy');

        Route::get('/legal', [AdminLegalSettingController::class, 'edit'])->name('legal.edit');
        Route::put('/legal', [AdminLegalSettingController::class, 'update'])->name('legal.update');

        Route::get('/smtp', [AdminSmtpSettingController::class, 'edit'])->name('smtp.edit');
        Route::put('/smtp', [AdminSmtpSettingController::class, 'update'])->name('smtp.update');
        Route::post('/smtp/test', [AdminSmtpSettingController::class, 'sendTest'])->middleware('throttle:5,1')->name('smtp.test');
    });

    // Data Master Jurusan
    Route::get('/majors', [AdminMajorController::class, 'index'])->name('majors.index');
    Route::post('/majors', [AdminMajorController::class, 'store'])->name('majors.store');
    Route::put('/majors/{major}', [AdminMajorController::class, 'update'])->name('majors.update');
    Route::delete('/majors/{major}', [AdminMajorController::class, 'destroy'])->name('majors.destroy');

    // Pengguna
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::put('/users/{managedUser}', [AdminUserController::class, 'update'])->name('users.update');
    Route::delete('/users/{managedUser}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    // Lowongan Kerja
    Route::get('/jobs', [AdminJobVacancyController::class, 'index'])->name('jobs.index');
    Route::post('/jobs', [AdminJobVacancyController::class, 'store'])->name('jobs.store');
    Route::put('/jobs/{job}', [AdminJobVacancyController::class, 'update'])->name('jobs.update');
    Route::patch('/jobs/{job}/toggle', [AdminJobVacancyController::class, 'toggle'])->name('jobs.toggle');
    Route::post('/jobs/{job}/hrd-link', [AdminJobVacancyController::class, 'toggleHrdLink'])->name('jobs.hrd-link');
    Route::delete('/jobs/{job}', [AdminJobVacancyController::class, 'destroy'])->name('jobs.destroy');

    // Lamaran Kerja
    Route::get('/applications', [AdminJobApplicationController::class, 'index'])->name('applications.index');
    Route::patch('/applications/bulk-status', [AdminJobApplicationController::class, 'bulkUpdateStatus'])->name('applications.bulk-status');
    Route::post('/applications/jobs/{job}/reject-remaining', [AdminJobApplicationController::class, 'rejectRemaining'])->name('applications.reject-remaining');
    Route::patch('/applications/{application}/status', [AdminJobApplicationController::class, 'updateStatus'])->name('applications.status');
    Route::delete('/applications/{application}', [AdminJobApplicationController::class, 'destroy'])->name('applications.destroy');

    // Kegiatan
    Route::get('/events', [AdminEventController::class, 'index'])->name('events.index');
    Route::post('/events', [AdminEventController::class, 'store'])->name('events.store');
    Route::put('/events/{event}', [AdminEventController::class, 'update'])->name('events.update');
    Route::patch('/events/{event}/toggle', [AdminEventController::class, 'toggle'])->name('events.toggle');
    Route::delete('/events/{event}', [AdminEventController::class, 'destroy'])->name('events.destroy');

    // Peserta Kegiatan & Scan QR Absensi
    Route::get('/participants', [AdminEventParticipantController::class, 'index'])->name('participants.index');
    Route::patch('/participants/bulk-status', [AdminEventParticipantController::class, 'bulkUpdateStatus'])->name('participants.bulk-status');
    Route::get('/participants/scan', [AdminEventParticipantController::class, 'scanForm'])->name('participants.scan');
    Route::post('/participants/scan', [AdminEventParticipantController::class, 'scanCheckIn'])->middleware('throttle:120,1')->name('participants.scan.submit');
    Route::patch('/participants/{participant}/status', [AdminEventParticipantController::class, 'updateStatus'])->name('participants.status');
    Route::delete('/participants/{participant}', [AdminEventParticipantController::class, 'destroy'])->name('participants.destroy');

    // Berita BKK & Manajemen Interaksi (Like & Balas Komentar)
    Route::get('/news', [AdminNewsController::class, 'index'])->name('news.index');
    Route::post('/news', [AdminNewsController::class, 'store'])->name('news.store');
    Route::get('/news/interactions', [AdminNewsInteractionController::class, 'index'])->name('news.interactions');
    Route::post('/news/{news}/like', [AdminNewsInteractionController::class, 'toggleLike'])->middleware('throttle:30,1')->name('news.like');
    Route::post('/news/comments/{comment}/reply', [AdminNewsInteractionController::class, 'reply'])->middleware('throttle:20,1')->name('news.comments.reply');
    Route::delete('/news/comments/{comment}', [AdminNewsInteractionController::class, 'destroyComment'])->name('news.comments.destroy');
    Route::put('/news/{news}', [AdminNewsController::class, 'update'])->name('news.update');
    Route::patch('/news/{news}/toggle', [AdminNewsController::class, 'toggle'])->name('news.toggle');
    Route::delete('/news/{news}', [AdminNewsController::class, 'destroy'])->name('news.destroy');

    // Rekap Alumni, Laporan Keterserapan & Export Excel
    Route::get('/alumni', [AdminAlumniController::class, 'index'])->name('alumni.index');
    Route::put('/alumni/{profile}', [AdminAlumniController::class, 'update'])->name('alumni.update');
    Route::delete('/alumni/{profile}', [AdminAlumniController::class, 'destroy'])->name('alumni.destroy');
    Route::get('/tracers', [AdminTracerController::class, 'index'])->name('tracers.index');
    Route::delete('/tracers/{submission}', [AdminTracerController::class, 'destroy'])->name('tracers.destroy');
    Route::get('/export/tracer', [AdminTracerController::class, 'export'])->middleware('throttle:15,1')->name('tracers.export');

    // Pusat Analitik & Ekspor Laporan Resmi (Kop BKK + Jawa Tengah)
    Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/print', [AdminAnalyticsController::class, 'print'])->middleware('throttle:20,1')->name('analytics.print');
    Route::get('/analytics/export', [AdminAnalyticsController::class, 'export'])->middleware('throttle:15,1')->name('analytics.export');
});
