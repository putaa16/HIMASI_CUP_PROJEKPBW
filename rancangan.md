Rancangan arsitektur **Sistem Informasi Pendaftaran HIMASI-Cup** ini menyatukan seluruh kebutuhan fungsional terbaru (`SRS-F-001` s.d. `SRS-F-029`) dan kebutuhan non-fungsional (`SRS-NF-001` s.d. `SRS-NF-014`) ke dalam kerangka kerja **Laravel 13**, basis data **MySQL**, antarmuka **Tailwind CSS**, pembayaran **Midtrans**, serta verifikasi OTP **Fonnte**.

## 1. Rancangan Fitur & Pemetaan Aktor

Setiap fitur dikelompokkan ke dalam 8 modul operasional yang dipetakan langsung ke 6 aktor pengguna dan 2 aktor sistem eksternal:

| Modul | Aktor | Ringkasan Fitur Utama | Referensi SRS |
| --- | --- | --- | --- |
| **1. Portal Publik** | Calon Peserta, Peserta | Halaman Home (timeline, informasi event), katalog kategori lomba aktif, serta halaman detail syarat & ketentuan tanpa menampilkan tautan grup WhatsApp. | SRS-F-001 s.d. 003; SRS-NF-003, 005, 006 |
| **2. Autentikasi & Keamanan Akun** | Calon Peserta, Seluruh Pengguna Terdaftar | Registrasi akun baru (dengan normalisasi nomor WA `628...`), Login, Logout, **Lupa Password** berbasis OTP WhatsApp (*guest*), dan **Ganti Password** berbasis OTP WhatsApp (*auth*). | SRS-F-004 s.d. 007, 027 s.d. 029; SRS-NF-001, 011 s.d. 014 |
| **3. Pendaftaran & Pembayaran Peserta** | Peserta | Pengisian formulir pendaftaran (individu/tim), unggah berkas persyaratan privat, penerbitan tagihan otomatis, pembayaran via Midtrans, alur **Bayar Ulang** saat gagal/kedaluwarsa, serta akses status lunas dan link grup WhatsApp. | SRS-F-008 s.d. 012; SRS-NF-003, 004, 009, 010 |
| **4. Integrasi Sistem Eksternal** | Midtrans, Fonnte | Pemrosesan checkout & penerimaan *webhook* notifikasi status transaksi Midtrans secara otomatis; pengiriman pesan kode OTP asinkron melalui API Fonnte. | SRS-F-013, 014, 027; SRS-NF-002, 004, 013 |
| **5. Operasional Admin** | Admin, Super Admin | Dashboard ringkasan pendaftar & status berkas, manajemen CRUD serta aktivasi/nonaktivasi kategori lomba, dan verifikasi data pendaftaran beserta berkas persyaratan peserta. | SRS-F-015 s.d. 017; SRS-NF-003, 005, 007 |
| **6. Keuangan Bendahara** | Bendahara, Super Admin | Dashboard total pemasukan & status transaksi, monitoring status pembayaran (`pending`, `paid`, `failed`, `expired`), serta rekapitulasi tagihan dan laporan keuangan. | SRS-F-018 s.d. 020; SRS-NF-004, 005 |
| **7. Monitoring Ketua Pelaksana** | Ketua Pelaksana, Super Admin | Tampilan *read-only* rekap seluruh peserta terdaftar, rekap peserta per kategori lomba, dan ringkasan keuangan menyeluruh. | SRS-F-021 s.d. 023; SRS-NF-001, 005 |
| **8. Pengawasan Super Admin** | Super Admin | Manajemen seluruh akun & pengaturan peran (RBAC), pengelolaan menyeluruh data peserta, serta dashboard pengawasan log aktivitas sistem dan pengguna. | SRS-F-024 s.d. 026; SRS-NF-001, 007

 |

---

## 2. Rancangan Arsitektur MVC (Laravel 13 + MySQL)

Untuk memenuhi prinsip pemeliharaan kode (`SRS-NF-008`), proyek menerapkan pola **MVC Berlapis** (*Thin Controller, Rich Service*):

```text
HTTP Request ──► Middleware (Auth / Role / Throttle)
                      │
                      ▼
                 Controller (Dipisah per Role) ──► FormRequest (Validasi Input)
                      │
         ┌────────────┴────────────┐
         ▼                         ▼
  Service / Job Layer        Model (Eloquent ORM) ◄──► MySQL & Cache
 (Midtrans, Fonnte, Log)           │
         │                         ▼
         └────────────────► Blade View + Tailwind CSS (Response)

```

### A. Lapisan Model & Skema Basis Data (MySQL)

Relasi utama dirancang dalam 6 tabel inti aplikasi ditambah tabel bawaan Laravel (`cache`, `jobs`, `failed_jobs`, `sessions`):

* **`users`**: `id`, `name`, `email` *(unique)*, `whatsapp_phone` *(unique, format `628...`)*, `institution`, `password` *(hashed)*, `role` (`peserta`, `admin`, `bendahara`, `ketua_pelaksana`, `super_admin`), `is_active`, `remember_token`, `timestamps`.
* **`competitions`**: `id`, `name`, `slug` *(unique)*, `type` (`individu`, `tim`), `description`, `rules`, `requirements_text`, `registration_fee` (`unsignedBigInteger`), `quota`, `whatsapp_group_link`, `registration_start`, `registration_end`, `is_active`, `timestamps`.
* **`registrations`**: `id`, `registration_code` *(unique)*, `user_id` *(FK)*, `competition_id` *(FK)*, `team_name` *(nullable)*, `member_details` *(JSON, nullable)*, `verification_status` (`pending`, `verified`, `rejected`), `verification_note`, `verified_by` *(FK ke `users`)*, `verified_at`, `timestamps`.
* **`registration_documents`**: `id`, `registration_id` *(FK)*, `document_type`, `file_path` *(disimpan di private disk)*, `original_name`, `mime_type`, `file_size`, `status` (`pending`, `approved`, `rejected`), `timestamps`.
* **`transactions`**: `id`, `registration_id` *(FK)*, `order_id` *(unique, dikirim ke Midtrans)*, `amount`, `status` (`pending`, `paid`, `failed`, `expired`), `payment_type`, `snap_token`, `payment_url`, `midtrans_transaction_id`, `paid_at`, `expired_at`, `gateway_payload` *(JSON)*, `timestamps`.
* **`activity_logs`**: `id`, `user_id` *(FK, nullable)*, `action`, `subject_type`, `subject_id`, `description`, `ip_address`, `user_agent`, `created_at`.

Relasi Eloquent yang digunakan:

* `User` `hasMany` `Registration` dan `hasMany` `ActivityLog`.
* `Competition` `hasMany` `Registration`.
* `Registration` `belongsTo` `User`, `belongsTo` `Competition`, `hasMany` `RegistrationDocument`, dan `hasMany` `Transaction` (termasuk relasi helper `latestTransaction()` dan `paidTransaction()` untuk mendukung riwayat *Bayar Ulang*).



### B. Struktur Folder MVC & Lapisan Pendukung

```text
app/
├── Enums/
│   ├── UserRole.php                   # peserta, admin, bendahara, ketua_pelaksana, super_admin
│   ├── TransactionStatus.php          # pending, paid, failed, expired
│   └── VerificationStatus.php         # pending, verified, rejected
├── Http/
│   ├── Controllers/
│   │   ├── PublicController.php
│   │   ├── Auth/
│   │   │   ├── RegisterController.php
│   │   │   ├── LoginController.php
│   │   │   ├── ForgotPasswordOtpController.php
│   │   │   └── PasswordChangeOtpController.php
│   │   ├── Peserta/
│   │   │   ├── DashboardController.php
│   │   │   ├── RegistrationController.php
│   │   │   └── PaymentController.php
│   │   ├── Admin/
│   │   │   ├── DashboardController.php
│   │   │   ├── CompetitionController.php
│   │   │   └── VerificationController.php
│   │   ├── Bendahara/
│   │   │   ├── DashboardController.php
│   │   │   └── FinanceReportController.php
│   │   ├── KetuaPelaksana/
│   │   │   └── RecapController.php
│   │   ├── SuperAdmin/
│   │   │   ├── MonitoringController.php
│   │   │   ├── UserManagementController.php
│   │   │   └── ParticipantController.php
│   │   ├── FileAccessController.php   # Akses unduh/preview berkas privat terotorisasi
│   │   └── Webhook/
│   │       └── MidtransWebhookController.php
│   ├── Middleware/
│   │   └── RoleMiddleware.php         # Didaftarkan via bootstrap/app.php sebagai alias 'role'
│   └── Requests/                      # Validasi terpisah per form & batas ukuran file 2-5 MB
├── Jobs/
│   └── SendWhatsAppOtpJob.php         # ShouldQueue + ShouldBeEncrypted
├── Models/
│   └── ... (6 Model Eloquent)
└── Services/
    ├── ActivityLogService.php
    ├── MidtransService.php
    ├── OtpThrottleService.php
    └── WhatsAppOtpService.php

```

### C. Pengaturan Middleware & Pengecualian CSRF (`bootstrap/app.php`)

Pada Laravel 13, registrasi alias middleware peran dan pengecualian CSRF untuk *webhook* Midtrans diletakkan terpusat di `bootstrap/app.php`:

* Alias `'role' => RoleMiddleware::class` dipakai pada grup rute (`role:peserta`, `role:admin,super_admin`, `role:bendahara,super_admin`, `role:ketua_pelaksana,super_admin`, `role:super_admin`).
* Rute `POST /api/webhook/midtrans` ditempatkan di `routes/api.php` (tanpa middleware sesi/CSRF) atau dikecualikan secara eksplisit, lalu divalidasi sepenuhnya melalui *signature key*.

---

## 3. Rancangan Antarmuka & Style (Tailwind CSS)

Antarmuka disusun dengan pendekatan **Mobile-First** menggunakan Blade Component dan Tailwind CSS (dikompilasi via Vite) agar formulir pendaftaran peserta nyaman di ponsel sekaligus padat informasi pada layar desktop panitia (`SRS-NF-006`).

### A. Tiga Layout Utama (`resources/views/layouts/`)

1. **`public.blade.php`**: *Navbar* transparan/sticky dengan tombol Login/Daftar, *hero section* HIMASI-Cup, *grid* kartu perlombaan (1 kolom di mobile, 2 di tablet, 3 di desktop), dan *footer*.
2. **`auth.blade.php`**: Kartu terpusat (`max-w-md`) dengan latar belakang bersih (`bg-slate-50`) khusus halaman Register, Login, dan Lupa Password OTP.
3. **`dashboard.blade.php`**: *Sidebar* navigasi responsif (collapsible drawer di mobile, fixed sidebar di desktop) yang merender menu secara dinamis berdasarkan `auth()->user()->role`, dilengkapi *topbar* profil, tautan Ganti Password, dan tombol Logout.

### B. Sistem Desain & Standar Visual

| Elemen | Standar Tailwind CSS | Kegunaan |
| --- | --- | --- |
| **Warna Utama (*Brand*)** | `indigo-600` / `indigo-700` (aksi utama), `slate-900` (teks judul) | Tombol utama, menu aktif sidebar, identitas HIMASI-Cup. |
| **Status Sukses / Lunas / WA** | `emerald-50` (bg), `emerald-700` (teks), `emerald-600` (tombol) | Status transaksi `paid`, berkas `verified`, tombol kirim OTP & gabung grup WhatsApp. |
| **Status Menunggu** | `amber-50` (bg), `amber-700` (teks) | Status transaksi `pending` dan verifikasi berkas `pending`. |
| **Status Gagal / Ditolak** | `rose-50` (bg), `rose-700` (teks) | Status `failed`, `expired`, `rejected`, serta pesan error validasi. |
| **Permukaan & Pembatas** | `bg-slate-50` (kanvas), `bg-white rounded-2xl ring-1 ring-slate-200` | Kartu ringkasan (*stat card*), kontainer formulir, dan pembungkus tabel. |

### C. Blade Components Reusable (`resources/views/components/`)

* `<x-status-badge :status="$trx->status" />`: Menyeragamkan warna lencana status di seluruh dashboard Peserta, Admin, Bendahara, dan Ketua Pelaksana.
* `<x-stat-card title="..." value="..." />`: Kartu metrik untuk 4 dashboard peran (`SRS-F-015`, `018`, `021`, `026`).
* `<x-table-wrapper>`: Pembungkus tabel responsif (`overflow-x-auto`) dilengkapi slot filter kategori, pencarian, dan *pagination* Laravel (`SRS-NF-005`).
* `<x-alert>` & `<x-otp-countdown>`: Umpan balik notifikasi dan pengunci tombol kirim ulang OTP selama 60 detik.

---

## 4. Rancangan Integrasi Payment Gateway (Midtrans)

Integrasi menggunakan **Midtrans Snap** karena menyediakan halaman/popup pembayaran siap pakai (QRIS, Virtual Account, E-Wallet) tanpa mengharuskan aplikasi HIMASI-Cup menangani data kartu secara langsung.

### A. Alur Transaksi, Webhook, dan Bayar Ulang

```text
[1] Peserta Submit Form Daftar
        │
        ▼ (DB::transaction)
[2] Simpan `registrations` + `registration_documents` (private disk)
    Buat `transactions` (status: pending, order_id: HCUP-{reg_id}-{uniq})
        │
        ▼
[3] MidtransService meminta Snap Token ke API Midtrans
    Simpan `snap_token` & `payment_url` ──► Tampilkan Snap Checkout ke Peserta
        │
        ▼
[4] Peserta Membayar di Midtrans ──► Midtrans kirim HTTP POST ke /api/webhook/midtrans
        │
        ▼
[5] MidtransWebhookController:
    - Verifikasi SHA-512 Signature Key (tolak 403 jika tidak cocok)
    - Cari `transactions` by `order_id` dengan `lockForUpdate()` dalam DB::transaction
    - Cek Idempotensi: jika status sudah `paid`, langsung return HTTP 200
    - Update status transaksi & catat `activity_logs`
        │
   ┌────┴─────────────────────────┐
   ▼ (paid)                       ▼ (failed / expired)
[6a] Tampilkan status Lunas    [6b] Tampilkan status Gagal + Tombol "Bayar Ulang"
     & render Link Grup WA          Klik Bayar Ulang ──► Buat baris `transactions` BARU
     dari server (SRS-F-012)        dengan `order_id` baru agar tidak bentrok di Midtrans

```

### B. Pemetaan Status Midtrans & Aturan Keamanan

* **Verifikasi Signature (`SRS-NF-002`)**: Hitung ulang `hash('sha512', $orderId . $statusCode . $grossAmount . config('services.midtrans.server_key'))` menggunakan nilai string `gross_amount` persis seperti yang dikirim payload JSON Midtrans (misalnya `"50000.00"`), lalu bandingkan dengan `hash_equals()`.
* **Pemetaan Status Transaksi**:
* `settlement`, atau `capture` dengan `fraud_status === 'accept'` $\rightarrow$ **`paid`** (isi `paid_at`).
* `pending` $\rightarrow$ **`pending`**.
* `deny` atau `cancel` $\rightarrow$ **`failed`**.
* `expire` $\rightarrow$ **`expired`**.


* **Alur Bayar Ulang (`SRS-F-011`)**: Midtrans menolak pembuatan transaksi baru jika memakai `order_id` yang sama. Oleh karena itu, setiap klik **Bayar Ulang** membatalkan/menandai percobaan lama sebagai `failed`/`expired` dan membuat baris baru pada tabel `transactions` dengan `order_id` baru (misalnya `HCUP-12-202612142310`). Riwayat transaksi gagal tetap tersimpan untuk audit Bendahara (`SRS-F-019`).


* **Proteksi Link Grup WhatsApp (`SRS-F-012`, `SRS-NF-003`)**: Controller hanya menyertakan kolom `competitions.whatsapp_group_link` ke view detail pendaftaran jika `$registration->transactions()->where('status', 'paid')->exists()` bernilai `true`.

---

## 5. Rancangan Integrasi OTP Gateway (Fonnte)

Integrasi Fonnte digunakan untuk dua alur keamanan akun dengan arsitektur layanan tunggal (`WhatsAppOtpService` + `OtpThrottleService` + `SendWhatsAppOtpJob`):

| Aspek | Alur Lupa Password (`guest`) | Alur Ganti Password (`auth`) |
| --- | --- | --- |
| **Identifikasi Akun** | Input nomor WhatsApp terdaftar (dinormalisasi ke `628...`), dicocokkan dengan `users.whatsapp_phone` aktif. | Diambil otomatis dari `auth()->user()->whatsapp_phone`. |
| **Syarat Validasi** | Nomor WA, Kode OTP 6 digit, Password Baru + Konfirmasi. | Password Saat Ini (`current_password`), Kode OTP 6 digit, Password Baru + Konfirmasi. |
| **Kunci Cache** | `forgot_password_otp:{user_id}` | `password_change_otp:{user_id}` |
| **Respon Permintaan OTP** | Pesan netral (*"Jika nomor terdaftar, OTP telah dikirim"*) untuk mencegah enumerasi akun. | Pesan langsung (atau galat 422 jika nomor WA profil belum diisi). |
| **Aksi Setelah Sukses** | Update password, rotasi `remember_token`, hapus cache OTP, redirect ke halaman Login. | Update password, hapus cache OTP, regenerasi sesi aktif, tampilkan status sukses.

 |

Aturan pengamanan yang mengikat kedua alur:

* **Nomor Pengirim Khusus**: Gunakan nomor WhatsApp cadangan khusus panitia HIMASI-Cup yang tertaut di dashboard Fonnte, bukan nomor pribadi.


* **Enkripsi & Hashing**: Kode OTP 6 digit di-hash menggunakan `Hash::make()` sebelum masuk ke Cache (TTL 5 menit, tanpa perpanjangan TTL saat salah input), sedangkan payload *Queue Job* dienkripsi lewat `ShouldBeEncrypted`.


* **Throttling Berlapis**: Jeda kirim ulang 60 detik per nomor, maksimal 5 permintaan/jam per pengguna, 10 permintaan/hari per nomor WhatsApp, 15 permintaan/menit per IP, serta maksimal 5 kali percobaan verifikasi per kode OTP.



---

## 6. Matriks Keselarasan Kebutuhan Non-Fungsional (SRS-NF-001 s.d. 014)

Tabel berikut memastikan seluruh 14 kebutuhan non-fungsional diterjemahkan langsung ke keputusan teknis pada rancangan:

| Nomor SRS-NF | Implementasi Konkret dalam Rancangan |
| --- | --- |
| **SRS-NF-001** | Hashing password Argon2id/Bcrypt bawaan Laravel, `RoleMiddleware` di semua grup rute, dan verifikasi `is_active` saat login. |
| **SRS-NF-002** | Blade escaping (`{{ }}`), Eloquent Query Builder, token `@csrf` pada semua form, dan validasi SHA-512 `signature_key` pada `MidtransWebhookController`. |
| **SRS-NF-003** | Unggahan dokumen disimpan di disk `local` (`storage/app/private`), diakses hanya melalui `FileAccessController` berotorisasi; link WA dirender di server khusus transaksi `paid`. |
| **SRS-NF-004** | `DB::transaction()` pada pendaftaran dan webhook, row locking (`lockForUpdate()`), dan pengecekan idempotensi status `paid`. |
| **SRS-NF-005** | Eager loading (`with(['user', 'competition', 'latestTransaction'])`), indeks pada kolom `role`, `status`, `order_id`, dan `paginate(15)` pada tabel rekap. |
| **SRS-NF-006** | Layout responsif *mobile-first* Tailwind CSS (form mobile-friendly untuk peserta, sidebar + tabel horizontal scroll untuk panitia). |
| **SRS-NF-007** | `ActivityLogService` mencatat login/logout, reset/ganti password, CRUD kategori, verifikasi berkas, perubahan role, dan update webhook ke tabel `activity_logs`. |
| **SRS-NF-008** | Struktur MVC terpisah per peran ditambah `FormRequest`, `Enums`, `Services` (`MidtransService`, `WhatsAppOtpService`), dan `Jobs`. |
| **SRS-NF-009** | Validasi MIME (`mimes:pdf,jpg,jpeg,png`) dan batas ukuran (`max:2048` atau `max:5120`) pada `FormRequest` unggah berkas. |
| **SRS-NF-010** | Halaman error kustom (`403`, `404`, `500`), penanganan kegagalan API dengan `try-catch`, dan fitur **Bayar Ulang** untuk transaksi gagal/kedaluwarsa. |
| **SRS-NF-011** | OTP 6 digit di-hash di Cache (TTL 5 menit), sekali pakai, tidak pernah ditulis ke log maupun dikembalikan via `withInput()`. |
| **SRS-NF-012** | `OtpThrottleService` (cooldown 60d, limit jam/hari/IP) + batas 5 kali salah input OTP + tombol *countdown* di UI. |
| **SRS-NF-013** | Pengiriman Fonnte lewat `SendWhatsAppOtpJob` (`ShouldQueue`, `timeout(10)`, `retry(2, 200)`), hanya mencatat status HTTP dan kode error di log. |
| **SRS-NF-014** | Helper `WhatsAppOtpService::normalizePhone()` menstandarkan seluruh input nomor ke `628...` sebelum disimpan ke MySQL atau dikirim ke Fonnte.

 |

Rancangan menyeluruh ini sudah siap dijadikan pegangan implementasi sekaligus bahan dokumentasi proyek. Sebagai langkah awal pembangunan di proyek Laravel 13 Anda, apakah Anda ingin kita lanjutkan dengan membuatkan seluruh **Migration, Model Eloquent, Enum, dan Database Seeder (5 Role + Contoh Kategori Lomba)** terlebih dahulu?