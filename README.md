# HIMASI-Cup — Portal Pendaftaran Perlombaan (Laravel 12 MVC)

Portal web resmi pendaftaran perlombaan **HIMASI-Cup** yang dibangun dengan **Laravel 12** menggunakan arsitektur **MVC (Model-View-Controller)** yang rapi, terstruktur per peran, dan mudah dipelajari oleh pemula.

---

## 1. Peran Pengguna & Hak Akses

| Peran | Akses Utama |
|---|---|
| **Tamu (Publik)** | Beranda, daftar perlombaan, detail ketentuan lomba, halaman kontak, login, registrasi akun peserta, lupa password |
| **Peserta** | Mendaftar cabang lomba, unggah KTM & karya desain, bayar tagihan via Midtrans Snap, pantau riwayat, unggah ulang berkas jika ditolak |
| **Admin** | Ringkasan pendaftar, kelola cabang lomba (CRUD + aktif/nonaktif), verifikasi berkas KTM/karya (Setujui / Tolak dengan catatan) |
| **Bendahara** | Monitoring pemasukan & status transaksi pembayaran, rekap pemasukan per cabang lomba, ekspor laporan ke CSV & Excel (`.xls`) |
| **Ketua Pelaksana** | Monitoring & rekap pelaksanaan bersifat **read-only** (total pendaftar, terverifikasi, lunas, dan sisa kuota) |
| **Super Admin** | Pengawasan penuh, kelola akun & peran pengguna, pengaturan global acara, persetujuan reset password manual, serta log aktivitas sistem |

---

## 2. Alur MVC di Proyek Ini (Panduan Pemula)

Setiap permintaan (HTTP Request) di Laravel mengalir melewati lapisan berikut secara berurutan:

```
Browser -> routes/web.php -> Middleware -> FormRequest -> Controller -> Service & Model -> Blade View
```

1. **Routes (`routes/web.php`)** — Menentukan URL dan menghubungkannya ke Controller yang tepat (dikelompokkan 1 sampai 10 berdasarkan peran).
2. **Middleware (`app/Http/Middleware/`)** — Memeriksa hak akses peran (`RoleMiddleware`) dan memastikan akun masih aktif (`EnsureUserIsActive`).
3. **FormRequest (`app/Http/Requests/`)** — Memvalidasi input form sebelum masuk ke Controller. Dikelompokkan per peran agar sejajar dengan Controller.
4. **Controller (`app/Http/Controllers/`)** — Menerima request, memanggil Model/Service, lalu mengembalikan View atau Redirect.
5. **Service (`app/Services/`)** — Menampung logika bisnis yang kompleks/eksternal agar Controller tetap ringkas (Midtrans, OTP WhatsApp, Laporan Keuangan, Audit Log).
6. **Model (`app/Models/`)** — Mewakili tabel database beserta relasi Eloquent, scope, dan helper status.
7. **View (`resources/views/`)** — Menampilkan HTML menggunakan Blade Template, Layout Partials, dan Blade Components.

---

## 3. Peta Struktur Folder

Struktur folder **Controller**, **FormRequest**, dan **Blade View** dibuat **sejajar per peran** sehingga mudah dicari:

```text
app/
├── Console/Commands/
│   └── SimulateMidtransWebhook.php   # Simulasi webhook Midtrans di lokal
├── Enums/
│   ├── FileVerificationStatus.php    # menunggu | disetujui | ditolak
│   ├── PaymentStatus.php             # menunggu | lunas | gagal | kedaluwarsa
│   └── UserRole.php                  # peserta | admin | bendahara | ketua | super_admin
├── Http/
│   ├── Controllers/
│   │   ├── PublicController.php      # Beranda, daftar/detail lomba, kontak
│   │   ├── FileAccessController.php  # Unduh/pratinjau berkas privat (KTM & karya)
│   │   ├── Auth/                     # AuthController, ChangePasswordController, ForgotPasswordOtpController
│   │   ├── Peserta/                  # RegistrationController, PaymentController
│   │   ├── Admin/                    # DashboardController, CompetitionController, VerificationController
│   │   ├── Bendahara/                # FinanceController
│   │   ├── Ketua/                    # RecapController
│   │   ├── SuperAdmin/               # DashboardController, UserManagementController, PasswordResetApprovalController
│   │   └── Webhook/                  # MidtransWebhookController
│   ├── Middleware/                   # RoleMiddleware, EnsureUserIsActive
│   └── Requests/
│       ├── Auth/                     # RegisterRequest, LoginRequest, ChangePasswordRequest
│       ├── Peserta/                  # StoreRegistrationRequest, ReuploadFilesRequest
│       ├── Admin/                    # SaveCompetitionRequest, VerifyRegistrationRequest
│       └── SuperAdmin/               # SaveUserRequest, UpdateSettingsRequest
├── Jobs/
│   └── SendWhatsAppOtpJob.php        # Pengiriman OTP WhatsApp lewat antrean terenkripsi
├── Models/
│   ├── User.php                      # Tabel users
│   ├── Competition.php               # Tabel competitions
│   ├── Registration.php              # Tabel registrations
│   ├── Member.php                    # Tabel members (data anggota & path KTM)
│   ├── Payment.php                   # Tabel payments (transaksi Midtrans)
│   ├── Setting.php                   # Tabel settings (pengaturan global acara)
│   ├── ActivityLog.php               # Tabel activity_logs (audit trail)
│   └── PasswordResetRequest.php      # Tabel password_reset_requests
├── Services/
│   ├── MidtransService.php           # Snap API, verifikasi signature, sinkronisasi status
│   ├── FinanceReportService.php      # Rekap keuangan & generator ekspor CSV / Excel (.xls)
│   ├── WhatsAppOtpService.php        # Pembuatan, hashing, & verifikasi OTP 6 digit
│   ├── OtpThrottleService.php        # Pembatasan cooldown & limit permintaan OTP
│   ├── Whatsapp.php                  # Client HTTP ke API Fonnte
│   └── ActivityLogService.php        # Pencatatan audit log sistem
└── Support/
    ├── Aturan.php                    # Aturan kelayakan buka/tutup/kuota lomba
    ├── Otp.php                       # Helper pembuatan & validasi kode OTP
    ├── Phone.php                     # Normalisasi nomor WhatsApp ke format 628...
    └── ValidationMessages.php        # Pesan validasi Bahasa Indonesia bersama

resources/
├── css/app.css                       # Stylesheet utama aplikasi
├── js/
│   ├── app.js                        # Entry point Vite (form guard, countdown, inisialisasi halaman)
│   └── pages/
│       ├── payment-snap.js           # Modal Midtrans Snap & polling status tagihan
│       └── change-password-otp.js    # Permintaan OTP AJAX pada halaman ganti password
└── views/
    ├── layouts/
    │   ├── app.blade.php             # Layout induk
    │   └── partials/                 # public-navbar, admin-topbar, admin-sidebar, admin-nav-links, footer
    ├── components/                   # <x-alert>, <x-form-field>, <x-stat-card>, <x-status-badge>, <x-table-wrapper>, <x-otp-countdown>
    ├── public/                       # home, kontak, lomba/index, lomba/show, lomba/_list
    ├── auth/                         # login, register, forgot, reset, change-password
    ├── peserta/                      # pendaftaran-form, riwayat, tagihan
    ├── admin/                        # dashboard, lomba, pendaftar
    ├── bendahara/                    # index
    ├── ketua/                        # index
    ├── superadmin/                   # dashboard, pengguna, logs, password-resets
    └── errors/                       # 403, 404, 500
```

---

## 4. Cara Menjalankan di Komputer Lokal

```bash
# 1. Instal dependensi PHP & Frontend
composer install
npm install

# 2. Salin konfigurasi environment & buat application key
cp .env.example .env
php artisan key:generate

# 3. Atur database, ADMIN_PASSWORD, ADMIN_PHONE, dan kunci Midtrans/Fonnte di .env
#    Lalu jalankan migrasi & seeder data contoh
php artisan migrate --seed

# 4. Build aset frontend (CSS & JS)
npm run build

# 5. Jalankan server lokal
php artisan serve
```

### Perintah Bermanfaat Saat Pengembangan

- **Menjalankan seluruh pengujian otomatis (Feature + Unit Test):**
  ```bash
  php artisan test
  ```
- **Merapikan format kode PHP (PSR-12 / Laravel Pint):**
  ```bash
  ./vendor/bin/pint
  ```
- **Simulasi Webhook Midtrans secara lokal (`APP_ENV=local`):**
  ```bash
  php artisan midtrans:webhook
  php artisan midtrans:webhook <ORDER_ID> --status=settlement
  ```
