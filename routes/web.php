<?php

use App\Http\Controllers\Admin\AlumniController as AdminAlumniController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\EventParticipantController as AdminEventParticipantController;
use App\Http\Controllers\Admin\JobApplicationController as AdminJobApplicationController;
use App\Http\Controllers\Admin\JobVacancyController as AdminJobVacancyController;
use App\Http\Controllers\Admin\MajorController as AdminMajorController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\SchoolController as AdminSchoolController;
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
use App\Http\Controllers\PublicPortalController;
use Illuminate\Support\Facades\Route;

// Publik (Beranda + Halaman Khusus Berita, Lowongan Kerja, Job Fair)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/berita', [PublicPortalController::class, 'newsIndex'])->name('public.news.index');
Route::get('/berita/{slug}', [PublicPortalController::class, 'newsShow'])->name('public.news.show');
Route::get('/lowongan-kerja', [PublicPortalController::class, 'jobsIndex'])->name('public.jobs.index');
Route::get('/lowongan-kerja/{id}', [PublicPortalController::class, 'jobsShow'])->name('public.jobs.show');
Route::get('/job-fair', [PublicPortalController::class, 'jobfairIndex'])->name('public.jobfair.index');
Route::get('/job-fair/{id}', [PublicPortalController::class, 'jobfairShow'])->name('public.jobfair.show');

// Guest Auth + OTP
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:60,1')->name('login.post');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:60,1')->name('register.post');

    Route::get('/verify-otp', [AuthController::class, 'showVerifyOtp'])->name('otp.verify.form');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->name('otp.verify.post');
    Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->middleware('throttle:30,1')->name('otp.resend');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetOtp'])->middleware('throttle:30,1')->name('password.email');

    Route::get('/reset-password', [AuthController::class, 'showResetPassword'])->name('password.reset.form');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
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
    Route::get('/lowongan/{id}', [AlumniJobController::class, 'show'])->name('alumni.jobs.show');
    Route::post('/lowongan/{id}/lamar', [AlumniJobController::class, 'apply'])->name('alumni.jobs.apply');
    Route::get('/lamaran', [AlumniJobController::class, 'myApplications'])->name('alumni.applications');
    Route::put('/lamaran/{id}', [AlumniJobController::class, 'updateApplication'])->name('alumni.applications.update');
    Route::delete('/lamaran/{id}', [AlumniJobController::class, 'destroyApplication'])->name('alumni.applications.destroy');

    Route::get('/kegiatan', [AlumniEventController::class, 'index'])->name('alumni.events.index');
    Route::get('/kegiatan-saya', [AlumniEventController::class, 'myEvents'])->name('alumni.events.mine');
    Route::delete('/kegiatan-saya/{id}', [AlumniEventController::class, 'cancelRegistration'])->name('alumni.events.cancel');
    Route::get('/kegiatan/{id}', [AlumniEventController::class, 'show'])->name('alumni.events.show');
    Route::post('/kegiatan/{id}/daftar', [AlumniEventController::class, 'register'])->name('alumni.events.register');
});

// Panel Admin (Role: super_admin & admin_bkk)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super_admin,admin_bkk'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Khusus Super Admin: Manajemen Sekolah
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/schools', [AdminSchoolController::class, 'index'])->name('schools.index');
        Route::post('/schools', [AdminSchoolController::class, 'store'])->name('schools.store');
        Route::put('/schools/{school}', [AdminSchoolController::class, 'update'])->name('schools.update');
        Route::delete('/schools/{school}', [AdminSchoolController::class, 'destroy'])->name('schools.destroy');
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
    Route::delete('/jobs/{job}', [AdminJobVacancyController::class, 'destroy'])->name('jobs.destroy');

    // Lamaran Kerja
    Route::get('/applications', [AdminJobApplicationController::class, 'index'])->name('applications.index');
    Route::patch('/applications/{application}/status', [AdminJobApplicationController::class, 'updateStatus'])->name('applications.status');
    Route::delete('/applications/{application}', [AdminJobApplicationController::class, 'destroy'])->name('applications.destroy');

    // Kegiatan
    Route::get('/events', [AdminEventController::class, 'index'])->name('events.index');
    Route::post('/events', [AdminEventController::class, 'store'])->name('events.store');
    Route::put('/events/{event}', [AdminEventController::class, 'update'])->name('events.update');
    Route::patch('/events/{event}/toggle', [AdminEventController::class, 'toggle'])->name('events.toggle');
    Route::delete('/events/{event}', [AdminEventController::class, 'destroy'])->name('events.destroy');

    // Peserta Kegiatan
    Route::get('/participants', [AdminEventParticipantController::class, 'index'])->name('participants.index');
    Route::patch('/participants/{participant}/status', [AdminEventParticipantController::class, 'updateStatus'])->name('participants.status');
    Route::delete('/participants/{participant}', [AdminEventParticipantController::class, 'destroy'])->name('participants.destroy');

    // Berita BKK
    Route::get('/news', [AdminNewsController::class, 'index'])->name('news.index');
    Route::post('/news', [AdminNewsController::class, 'store'])->name('news.store');
    Route::put('/news/{news}', [AdminNewsController::class, 'update'])->name('news.update');
    Route::patch('/news/{news}/toggle', [AdminNewsController::class, 'toggle'])->name('news.toggle');
    Route::delete('/news/{news}', [AdminNewsController::class, 'destroy'])->name('news.destroy');

    // Rekap Alumni, Laporan Keterserapan & Export Excel
    Route::get('/alumni', [AdminAlumniController::class, 'index'])->name('alumni.index');
    Route::put('/alumni/{profile}', [AdminAlumniController::class, 'update'])->name('alumni.update');
    Route::delete('/alumni/{profile}', [AdminAlumniController::class, 'destroy'])->name('alumni.destroy');
    Route::get('/tracers', [AdminTracerController::class, 'index'])->name('tracers.index');
    Route::delete('/tracers/{submission}', [AdminTracerController::class, 'destroy'])->name('tracers.destroy');
    Route::get('/export/tracer', [AdminTracerController::class, 'export'])->name('tracers.export');
});
