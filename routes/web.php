<?php

use App\Http\Controllers\Admin\CompetitionController as AdminCompetitionController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\VerificationController as AdminVerificationController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\ForgotPasswordOtpController;
use App\Http\Controllers\Bendahara\FinanceController;
use App\Http\Controllers\FileAccessController;
use App\Http\Controllers\Ketua\RecapController;
use App\Http\Controllers\Peserta\PaymentController as PesertaPaymentController;
use App\Http\Controllers\Peserta\RegistrationController as PesertaRegistrationController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SuperAdmin\ContactPageController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\PasswordResetApprovalController;
use App\Http\Controllers\SuperAdmin\UserManagementController;
use App\Http\Controllers\Webhook\MidtransWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Daftar Rute Web Sistem HIMASI-Cup (Dikelompokkan Berdasarkan Peran & Alur)
|--------------------------------------------------------------------------
*/

// 1. Portal Publik (dapat diakses tanpa login)
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/lomba', [PublicController::class, 'index'])->name('lomba.index');
Route::get('/lomba/{lomba:slug}', [PublicController::class, 'show'])->name('lomba.show');
Route::get('/kontak', [PublicController::class, 'contact'])->name('kontak');

// 2. Pendaftaran & Pembayaran (khusus peran Peserta)
Route::middleware(['auth', 'role:peserta'])->group(function (): void {
    Route::get('/lomba/{lomba:slug}/daftar', [PesertaRegistrationController::class, 'form'])->name('lomba.form');
    Route::post('/lomba/{lomba:slug}/daftar', [PesertaRegistrationController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/riwayat', [PesertaRegistrationController::class, 'riwayat'])->name('riwayat');

    Route::get('/tagihan/{registration}', [PesertaPaymentController::class, 'tagihan'])->name('peserta.tagihan');
    Route::post('/tagihan/{registration}/bayar', [PesertaPaymentController::class, 'bayar'])
        ->middleware('throttle:15,1')
        ->name('peserta.bayar');
    Route::get('/tagihan/{registration}/status', [PesertaPaymentController::class, 'status'])
        ->middleware('throttle:30,1')
        ->name('peserta.status');
    Route::post('/tagihan/{registration}/unggah-ulang', [PesertaRegistrationController::class, 'reupload'])
        ->middleware('throttle:10,1')
        ->name('peserta.reupload');
});

// 3. Akses Berkas Privat (KTM & Karya Desain)
Route::middleware(['auth', 'role:peserta,admin,ketua,super_admin'])
    ->get('/registrasi/{registration}/berkas/{type}', [FileAccessController::class, 'show'])
    ->name('peserta.berkas');

// 4. Webhook Midtrans (CSRF dikecualikan di bootstrap/app.php)
Route::post('/midtrans/webhook', [MidtransWebhookController::class, 'handle'])->name('midtrans.webhook');

// 5. Autentikasi Tamu (belum login)
Route::middleware('guest')->group(function (): void {
    Route::get('/daftar-akun', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar-akun', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/daftar-akun/otp/kirim', [AuthController::class, 'sendRegisterOtp'])
        ->middleware('throttle:15,1')
        ->name('register.otp.send');
    Route::post('/daftar-akun/otp/verifikasi', [AuthController::class, 'verifyRegisterOtp'])
        ->middleware('throttle:20,1')
        ->name('register.otp.verify');

    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::get('/lupa-password', [ForgotPasswordOtpController::class, 'showForgot'])->name('password.forgot');
    Route::post('/lupa-password', [ForgotPasswordOtpController::class, 'send'])->middleware('throttle:20,1');
    Route::get('/reset-password', [ForgotPasswordOtpController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [ForgotPasswordOtpController::class, 'update'])->middleware('throttle:15,1');
});

// 6. Autentikasi Pengguna Login (Semua Peran)
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('active')->group(function (): void {
        Route::get('/ganti-password', [ChangePasswordController::class, 'show'])->name('password.change');
        Route::post('/ganti-password/otp', [ChangePasswordController::class, 'sendOtp'])->middleware('throttle:20,1')->name('password.change.otp');
        Route::post('/ganti-password', [ChangePasswordController::class, 'update'])->middleware('throttle:15,1')->name('password.change.update');
    });
});

// 7. Operasional Admin (Admin & Super Admin)
Route::middleware(['auth', 'role:admin,super_admin'])->prefix('pengelola')->group(function (): void {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard.admin');

    Route::get('/lomba', [AdminCompetitionController::class, 'index'])->name('pengelola.lomba');
    Route::get('/lomba/tambah', [AdminCompetitionController::class, 'create'])->name('pengelola.lomba.create');
    Route::post('/lomba', [AdminCompetitionController::class, 'store'])->name('pengelola.lomba.store');
    Route::get('/lomba/{lomba}/edit', [AdminCompetitionController::class, 'edit'])->name('pengelola.lomba.edit');
    Route::put('/lomba/{lomba}', [AdminCompetitionController::class, 'update'])->name('pengelola.lomba.update');
    Route::post('/lomba/{lomba}/toggle', [AdminCompetitionController::class, 'toggle'])->name('pengelola.lomba.toggle');
    Route::delete('/lomba/{lomba}', [AdminCompetitionController::class, 'destroy'])->name('pengelola.lomba.hapus');
    Route::post('/lomba/{lomba}/pulihkan', [AdminCompetitionController::class, 'restore'])->name('pengelola.lomba.pulihkan');

    Route::get('/pendaftar', [AdminVerificationController::class, 'index'])->name('pengelola.pendaftar');
    Route::post('/pendaftar/{registration}/verifikasi', [AdminVerificationController::class, 'verify'])->name('pengelola.verifikasi');
});

// 8. Keuangan Bendahara (Bendahara & Super Admin)
Route::middleware(['auth', 'role:bendahara,super_admin'])->group(function (): void {
    Route::get('/bendahara', [FinanceController::class, 'index'])->name('dashboard.bendahara');
    Route::get('/bendahara/ekspor', [FinanceController::class, 'export'])->name('dashboard.bendahara.export');
});

// 9. Monitoring & Ekspor Laporan Ketua Pelaksana (Read-Only)
Route::middleware(['auth', 'role:ketua,super_admin'])->group(function (): void {
    Route::get('/ketua-pelaksana', [RecapController::class, 'index'])->name('dashboard.ketua');
    Route::get('/ketua-pelaksana/ekspor', [RecapController::class, 'export'])->name('dashboard.ketua.export');
});

// 10. Pengawasan & Pengaturan Sistem (khusus Super Admin)
Route::middleware(['auth', 'role:super_admin'])->prefix('superadmin')->group(function (): void {
    Route::get('/', [SuperAdminDashboardController::class, 'index'])->name('dashboard.superadmin');
    Route::get('/kontak', [ContactPageController::class, 'edit'])->name('pengelola.kontak');
    Route::put('/kontak', [ContactPageController::class, 'update'])->name('pengelola.kontak.update');
    Route::get('/log-aktivitas', [SuperAdminDashboardController::class, 'logs'])->name('pengelola.logs');
    Route::post('/pengaturan', [SuperAdminDashboardController::class, 'updateSettings'])->name('pengelola.settings');

    Route::get('/permohonan-reset-password', [PasswordResetApprovalController::class, 'index'])->name('pengelola.password-resets');
    Route::post('/permohonan-reset-password/{passwordResetRequest}/setujui', [PasswordResetApprovalController::class, 'approve'])->name('pengelola.password-resets.approve');
    Route::post('/permohonan-reset-password/{passwordResetRequest}/tolak', [PasswordResetApprovalController::class, 'reject'])->name('pengelola.password-resets.reject');

    Route::get('/pengguna', [UserManagementController::class, 'index'])->name('pengelola.pengguna');
    Route::post('/pengguna', [UserManagementController::class, 'store'])->name('pengelola.pengguna.store');
    Route::put('/pengguna/{user}', [UserManagementController::class, 'update'])->name('pengelola.pengguna.update');
    Route::post('/pengguna/{user}/toggle', [UserManagementController::class, 'toggle'])->name('pengelola.pengguna.toggle');
    Route::delete('/pengguna/{user}', [UserManagementController::class, 'destroy'])->name('pengelola.pengguna.hapus');
});
