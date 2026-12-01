<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\EndUserController;
use App\Http\Controllers\TestEquipmentController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\QuotationController;

// Halaman Login Publik
Route::get('/', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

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

    // --- MASTER DATA (Hanya Supervisor) ---
    Route::middleware(['role:Supervisor,supervisor'])->group(function () {
        Route::resource('customers', CustomerController::class);
        Route::resource('end_users', EndUserController::class);
        Route::resource('staffs', StaffController::class);
    });

    // --- INVENTORI ALAT: WRITE — Khusus Role Logistik / Logistics ---
    // (Ditempatkan sebelum /equipments/{equipment} agar 'create' tidak tertangkap sebagai parameter {equipment})
    Route::middleware(['role:Logistics,logistics,logistik'])->group(function () {
        Route::get('/equipments/create', [TestEquipmentController::class, 'create'])->name('equipments.create');
        Route::post('/equipments', [TestEquipmentController::class, 'store'])->name('equipments.store');
        Route::get('/equipments/{equipment}/edit', [TestEquipmentController::class, 'edit'])->name('equipments.edit');
        Route::put('/equipments/{equipment}', [TestEquipmentController::class, 'update'])->name('equipments.update');
        Route::delete('/equipments/{equipment}', [TestEquipmentController::class, 'destroy'])->name('equipments.destroy');
        // Toggle status ketersediaan alat
        Route::patch('/equipments/{equipment}/toggle-status', [TestEquipmentController::class, 'toggleStatus'])->name('equipments.toggle-status');
    });

    // --- INVENTORI ALAT: READ — Supervisor, Director/Direktur, Logistics/Logistik ---
    Route::middleware(['role:Supervisor,supervisor,Director,director,direktur,Logistics,logistics,logistik'])->group(function () {
        Route::get('/equipments', [TestEquipmentController::class, 'index'])->name('equipments.index');
        Route::get('/equipments/{equipment}', [TestEquipmentController::class, 'show'])->name('equipments.show');
    });

    // --- AKSES BERSAMA: Lihat daftar & detail proyek (Semua role yang sudah login) ---
    // Supervisor & Director: lihat semua proyek
    // Staff, Finance, Logistics: lihat proyek yang relevan dengan peran mereka
    Route::middleware(['role:Supervisor,supervisor,Director,director,direktur,Staff,staff,Finance,finance,keuangan,Logistics,logistics,logistik'])->group(function () {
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

    // --- QUOTATION: VERIFIKASI (Logistics & Finance) ---
    Route::middleware(['role:Logistics,logistics,logistik,Finance,finance,keuangan'])->group(function () {
        Route::post('/quotations/{quotation}/verify/{jenis}', [QuotationController::class, 'verify'])->name('quotations.verify');
    });

    // --- QUOTATION: APPROVAL DIRECTOR ---
    Route::middleware(['role:Director,director,direktur'])->group(function () {
        Route::post('/quotations/{quotation}/approve', [QuotationController::class, 'approve'])->name('quotations.approve');
        Route::post('/quotations/{quotation}/reject', [QuotationController::class, 'reject'])->name('quotations.reject');
    });

    // --- QUOTATION: READ, DOWNLOAD FILE PRIVAT & PDF (Tanpa Staff) ---
    Route::middleware(['role:Supervisor,supervisor,Director,director,direktur,Finance,finance,keuangan,Logistics,logistics,logistik'])->group(function () {
        Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
        Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
        Route::get('/quotations/{quotation}/verifications/{verification}/download', [QuotationController::class, 'downloadVerificationFile'])->name('quotations.verifications.download');
        Route::get('/quotations/{quotation}/pdf/{version?}', [QuotationController::class, 'downloadPdf'])->name('quotations.pdf');
    });

});
