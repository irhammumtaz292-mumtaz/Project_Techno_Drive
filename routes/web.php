<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\Auth\GoogleAuthController;

// Halaman Login Publik
// Halaman Login Publik (Hanya via Google OAuth)
Route::middleware(['guest'])->group(function () {
    Route::get('/', [AuthController::class, 'showLoginForm'])->name('login');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.login');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// === AREA UTAMA (HARUS LOGIN) ===
// (Biarkan seluruh kode di dalam Route::middleware(['auth'])->group(...) tetap sama seperti aslinya)

// === AREA UTAMA (HARUS LOGIN) ===
Route::middleware(['auth'])->group(function () {
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Notifikasi per user/role
    Route::get('/notifications/{notification}/read', function (string $notification) {
        $notif = auth()->user()->notifications()->where('id', $notification)->firstOrFail();
        $notif->markAsRead();
        return redirect($notif->data['url'] ?? route('dashboard'));
    })->name('notifications.read');
    Route::post('/notifications/read-all', function () {
        auth()->user()->unreadNotifications->markAsRead();
        return back();
    })->name('notifications.read-all');

    // --- KELOLA AKUN & STAFF (Hanya Supervisor) ---
    Route::middleware(['role:Supervisor,supervisor'])->group(function () {
        Route::resource('staffs', StaffController::class);
    });

    // --- AKSES BERSAMA: Lihat daftar & detail proyek (Semua role yang sudah login) ---
    // Supervisor & Director: lihat semua proyek
    // Staff: lihat proyek yang ditugaskan
    Route::middleware(['role:Supervisor,supervisor,Director,director,direktur,Staff,staff'])->group(function () {
        Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::get('/projects/{project}/final-reports/{finalReport}/download', [ProjectController::class, 'downloadFinalReport'])->name('projects.final-reports.download');
    });

    // --- PROYEK: TANDAI SELESAI & REVIEW FINAL REPORT (Supervisor / Director) ---
    Route::middleware(['role:Supervisor,supervisor,Director,director,direktur'])->group(function () {
        Route::post('/projects/{project}/complete', [ProjectController::class, 'complete'])->name('projects.complete');
    });

    Route::middleware(['role:Supervisor,supervisor'])->group(function () {
        Route::post('/projects/{project}/final-reports/{finalReport}/review', [ProjectController::class, 'reviewFinalReport'])->name('projects.final-reports.review');
    });

    // --- PROYEK: UPLOAD FINAL REPORT (Khusus Staff ditugaskan) ---
    Route::middleware(['role:Staff,staff'])->group(function () {
        Route::post('/projects/{project}/final-reports', [ProjectController::class, 'uploadFinalReport'])->name('projects.final-reports.store');
    });

    // --- QUOTATION: WRITE & AKSI SUPERVISOR ---
    Route::middleware(['role:Supervisor,supervisor'])->group(function () {
        Route::get('/quotations/create', [QuotationController::class, 'create'])->name('quotations.create');
        Route::post('/quotations', [QuotationController::class, 'store'])->name('quotations.store');
        Route::get('/quotations/{quotation}/edit', [QuotationController::class, 'edit'])->name('quotations.edit');
        Route::put('/quotations/{quotation}', [QuotationController::class, 'update'])->name('quotations.update');
        Route::post('/quotations/{quotation}/submit', [QuotationController::class, 'submit'])->name('quotations.submit');
        Route::post('/quotations/{quotation}/convert', [QuotationController::class, 'convert'])->name('quotations.convert');
        Route::post('/quotations/{quotation}/close-lost', [QuotationController::class, 'closeLost'])->name('quotations.close-lost');
    });

    // --- QUOTATION: APPROVAL DIRECTOR ---
    Route::middleware(['role:Director,director,direktur'])->group(function () {
        Route::post('/quotations/{quotation}/approve', [QuotationController::class, 'approve'])->name('quotations.approve');
        Route::post('/quotations/{quotation}/reject', [QuotationController::class, 'reject'])->name('quotations.reject');
    });

    // --- QUOTATION: READ & PDF (Supervisor & Director) ---
    Route::middleware(['role:Supervisor,supervisor,Director,director,direktur'])->group(function () {
        Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
        Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
        Route::get('/quotations/{quotation}/pdf/{version?}', [QuotationController::class, 'downloadPdf'])->name('quotations.pdf');

        // Arsip PO & BAST (Supervisor & Director dapat melihat & view inline)
        Route::get('/arsip/po', [ArchiveController::class, 'index'])->defaults('type', 'po')->name('archives.po.index');
        Route::get('/arsip/bast', [ArchiveController::class, 'index'])->defaults('type', 'bast')->name('archives.bast.index');
        Route::get('/arsip/{type}/{archive}', [ArchiveController::class, 'show'])
            ->whereIn('type', ['po', 'bast'])
            ->whereNumber('archive')
            ->name('archives.show');
    });

    // --- ARSIP PO & BAST: UPLOAD (Khusus Supervisor) ---
    Route::middleware(['role:Supervisor,supervisor'])->group(function () {
        Route::get('/arsip/{type}/create', [ArchiveController::class, 'create'])
            ->whereIn('type', ['po', 'bast'])
            ->name('archives.create');
        Route::post('/arsip/{type}', [ArchiveController::class, 'store'])
            ->whereIn('type', ['po', 'bast'])
            ->name('archives.store');
    });

});
