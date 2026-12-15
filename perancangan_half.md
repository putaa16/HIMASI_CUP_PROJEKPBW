# Rancangan Terpadu & Blueprint Optimasi Sistem HIMASI-Cup

Dokumen ini mengombinasikan **target arsitektur ideal** pada [`rancangan.md`](rancangan.md) (`SRS-F-001` s.d. `SRS-F-029` dan `SRS-NF-001` s.d. `SRS-NF-014`) dengan **hasil audit kelemahan kode sumber eksisting** pada [`perancangan.md`](perancangan.md). Tujuannya adalah menghasilkan panduan optimasi **inkremental** pada proyek **Laravel 12 + MySQL** yang sudah berjalan—memperbaiki seluruh celah keamanan dan bug fungsional, menyelaraskan struktur MVC ke 8 modul inti `rancangan.md`, serta membersihkan fitur di luar ruang lingkup (seperti **Live Pertandingan**).

---

## 1. Prinsip Penyelarasan (Bridging `rancangan.md` + `perancangan.md`)

1. **Evolusi Inkremental, Bukan Tulis Ulang dari Nol:** Mempertahankan tabel inti eksisting (`users`, `competitions`, `registrations`, `members`, `payments`, `activity_logs`, `settings`, `password_reset_requests`) dan menyempurnakannya lewat **migrasi aditif** (penambahan kolom, *unique constraint*, dan indeks performa) agar data yang sudah ada tetap aman.
2. **Penyelarasan Stack Aktual:** Dokumentasi dan implementasi diseragamkan pada **Laravel 12** (`php ^8.2`, `laravel/framework ^12.0`), **MySQL**, **Vite + Tailwind CSS v4**, **Midtrans Snap**, dan **Fonnte WhatsApp API**.
3. **Fokus Ruang Lingkup 8 Modul `rancangan.md`:** Fitur di luar spesifikasi SRS—yaitu **Live Pertandingan / Scoreboard** (`match_results`, `/live-status`, `pengelola.pertandingan`, `MatchResult`, `MatchResultSeeder`)—**dihapus** agar sistem ramping, konsisten dengan SRS, dan mudah dipelihara.
4. **Prioritas Perbaikan Berbasis Risiko:** Bug kritis (pembayaran *Bayar Ulang*, *race condition* webhook, bug mass-assignment `role`, dan berkas verifikasi Admin yang tidak tampil) diselesaikan lebih dulu sebelum refactoring arsitektur dan UI.

---

## 2. Pemetaan 8 Modul Operasional Terpadu

| Modul | Aktor | Status Eksisting | Fokus Optimasi Terpadu | Referensi SRS |
| --- | --- | --- | --- | --- |
| **1. Portal Publik** | Calon Peserta, Peserta | Berjalan | Tambahkan deskripsi & jadwal per lomba; pastikan link grup WA tidak pernah tampil di publik. | SRS-F-001–003; NF-003, 006 |
| **2. Autentikasi & Keamanan Akun** | Calon Peserta, Seluruh Pengguna | Parsial (belum ada Ganti Password; OTP *dead code*) | Tambah fitur **Ganti Password**, aktifkan **OTP WA Fonnte via Queue** + *throttling* berlapis, pertahankan *approval* Super Admin sebagai *fallback* darurat, dan cek `is_active` saat login. | SRS-F-004–007, 027–029; NF-001, 011–014 |
| **3. Pendaftaran & Pembayaran Peserta** | Peserta (`role:peserta`) | Ada bug *Bayar Ulang* & tanpa unggah ulang berkas | Kunci rute dengan `role:peserta`; buat record `Payment` baru saat **Bayar Ulang**; tampilkan status bayar di riwayat, catatan penolakan, form unggah ulang berkas, dan link grup WA **per lomba** khusus status `lunas`. | SRS-F-008–012; NF-003, 004, 009, 010 |
| **4. Integrasi Eksternal (Midtrans & Fonnte)** | Midtrans, Fonnte | Webhook belum idempoten; Fonnte sinkron | Bangun `MidtransService` (`timeout` + `try-catch`), webhook `lockForUpdate` + idempoten + cek `fraud_status` + pisah `kedaluwarsa`; kirim WA lewat `SendWhatsAppOtpJob` (`ShouldQueue`, `ShouldBeEncrypted`). | SRS-F-013, 014, 027; NF-002, 004, 013 |
| **5. Operasional Admin** | Admin, Super Admin | Berkas tidak terlihat; Edit Lomba belum ada | Tambahkan tampilan anggota tim + tautan preview/unduh KTM & karya di verifikasi, catat `verified_by` & `verified_at`, tambah UI **Edit Lomba** & kolom `description`/WA/jadwal per lomba. | SRS-F-015–017; NF-003, 005, 007 |
| **6. Keuangan Bendahara** | Bendahara, Super Admin | Filter HTML statis; belum ada laporan | Aktifkan `<form>` filter pencarian/lomba/status (`menunggu`, `lunas`, `gagal`, `kedaluwarsa`), rekap pemasukan per cabang lomba, dan ekspor laporan CSV/PDF. | SRS-F-018–020; NF-004, 005 |
| **7. Monitoring Ketua Pelaksana** | Ketua (`ketua`), Super Admin | Berjalan (*read-only*) | Lengkapi rekap terfilter per kategori (termasuk kuota terisi vs total, status verifikasi, dan status lunas) tetap dalam mode *read-only*. | SRS-F-021–023; NF-001, 005 |
| **8. Pengawasan Super Admin** | Super Admin | Bug `role`; log minim | Perbaiki bug mass-assignment `role` & normalisasi HP, tambah Edit User & toggle `is_active`, lengkapi halaman `activity_logs` berpaginasi & terfilter untuk seluruh aksi kritikal. | SRS-F-024–026; NF-001, 007 |

---

## 3. Skema Basis Data Teroptimasi (Strategi Migrasi Aditif)

Daripada mengganti nama seluruh tabel eksisting, skema disempurnakan melalui **satu migrasi evolusi** agar kompatibel dengan data dan seeder saat ini:

| Tabel Eksisting | Penambahan Kolom & Constraint | Indeks Performa Baru | Tujuan Optimasi |
| --- | --- | --- | --- |
| **`users`** | `is_active` (`boolean`, default `true`), `institution` (`string`, nullable) | `index('role')`, `index('is_active')` | Penangguhan akun tanpa hapus paksa (aman terhadap FK) & informasi asal kampus/instansi. |
| **`competitions`** | `description` (`text`, nullable), `whatsapp_group_link` (`string`, nullable), `registration_start` (`date`, nullable), `registration_end` (`date`, nullable) | `index('active')` | Memperbaiki bug validasi `description`, mendukung link grup WA dan jadwal buka-tutup **per cabang lomba** (fallback ke `settings` jika kosong). |
| **`registrations`** | `registration_code` (`string(24)`, unique), `verified_by` (`FK users`, nullable, `nullOnDelete`), `verified_at` (`timestamp`, nullable) | `unique(['user_id', 'competition_id'])`, `index('file_status')` | Mencegah pendaftaran ganda di level DB, memberi kode pendaftaran unik (`HCUP-2026-0001`), dan jejak auditor verifikasi. |
| **`members`** | *(tetap: `id`, `registration_id`, `name`, `ktm_path`)* | `index('registration_id')` | Menjaga kesederhanaan berkas KTM per anggota tim. |
| **`payments`** | `gateway_payload` (`json`, nullable); perlebar `status` ke `string(16)` (`menunggu`, `lunas`, `gagal`, `kedaluwarsa`) | `index('status')`, `index(['registration_id', 'status'])` | Audit payload Midtrans, pemisahan status `gagal` vs `kedaluwarsa`, dan riwayat multi-transaksi untuk **Bayar Ulang**. |
| **`activity_logs`** | `subject_type` (`string`, nullable), `subject_id` (`unsignedBigInteger`, nullable), `ip_address` (`string(45)`, nullable), `user_agent` (`text`, nullable) | `index(['user_id', 'created_at'])`, `index(['subject_type', 'subject_id'])` | Audit trail lengkap sesuai `SRS-NF-007` untuk investigasi insiden. |
| **`match_results`** | **Dihapus (drop)** | — | Menghilangkan modul Live Pertandingan yang berada di luar ruang lingkup `rancangan.md`. |
| **`password_otps`** | **Dihapus (drop)** bila OTP dipindah ke Cache ter-hash (`rancangan.md`) | — | Menghilangkan *dead table* dan mengurangi permukaan kebocoran data OTP. |

> **Catatan Relasi Eloquent pada `Registration`:**
> Pertahankan `payments()` (`hasMany`) dan `payment()` (`hasOne()->latestOfMany()`), lalu tambahkan helper `paidPayment()` (`hasOne()->where('status', 'lunas')`) agar pengecekan lunas untuk membuka link grup WhatsApp dan kuota lomba tetap akurat meski peserta melakukan beberapa kali *Bayar Ulang*.

---

## 4. Arsitektur MVC Berlapis Target (Laravel 12)

Memecah `PengelolaController` (223 baris) dan memindahkan logika bisnis dari controller ke lapisan khusus sesuai `SRS-NF-008`:

```text
app/
├── Enums/
│   ├── UserRole.php                   # peserta, admin, bendahara, ketua, super_admin
│   ├── PaymentStatus.php              # menunggu, lunas, gagal, kedaluwarsa
│   └── FileVerificationStatus.php     # menunggu, disetujui, ditolak
├── Http/
│   ├── Controllers/
│   │   ├── PublicController.php               # Home, daftar lomba, detail, kontak
│   │   ├── FileAccessController.php           # Preview & unduh KTM/karya privat (cek Storage::exists)
│   │   ├── Auth/
│   │   │   ├── AuthController.php             # Register, Login (cek is_active), Logout
│   │   │   ├── ForgotPasswordOtpController.php# Lupa password (OTP WA + fallback approval)
│   │   │   └── ChangePasswordController.php   # Ganti password (auth + current_password + OTP)
│   │   ├── Peserta/
│   │   │   ├── RegistrationController.php     # Daftar lomba, riwayat, unggah ulang berkas ditolak
│   │   │   └── PaymentController.php          # Tagihan, bayar, bayar ulang (order_id baru), cek status
│   │   ├── Admin/
│   │   │   ├── DashboardController.php
│   │   │   ├── CompetitionController.php      # CRUD + Edit + Toggle aktif
│   │   │   └── VerificationController.php     # Detail pendaftar, berkas, setujui/tolak
│   │   ├── Bendahara/
│   │   │   └── FinanceController.php          # Dashboard, filter transaksi, rekap & ekspor CSV
│   │   ├── Ketua/
│   │   │   └── RecapController.php            # Monitoring read-only peserta & keuangan
│   │   ├── SuperAdmin/
│   │   │   ├── DashboardController.php        # Pengawasan, pengaturan sistem, log aktivitas
│   │   │   ├── UserManagementController.php   # CRUD, edit role aman, toggle is_active
│   │   │   └── PasswordResetApprovalController.php # Fallback persetujuan reset manual
│   │   └── Webhook/
│   │       └── MidtransWebhookController.php  # Signature SHA-512, lockForUpdate, idempoten
│   ├── Middleware/
│   │   └── RoleMiddleware.php                 # + cek $request->user()->is_active
│   └── Requests/                              # Validasi terpisah (StoreRegistrationRequest, dll.)
├── Jobs/
│   └── SendWhatsAppOtpJob.php                 # ShouldQueue + ShouldBeEncrypted + retry(2, 200)
├── Services/
│   ├── ActivityLogService.php                 # Pencatatan terpusat + IP & User-Agent
│   ├── MidtransService.php                    # Pembuatan Snap Token (timeout + try-catch)
│   ├── OtpThrottleService.php                 # Cooldown 60d, limit jam/hari/IP, max 5 tries
│   └── WhatsAppOtpService.php                 # Generate, hash Cache TTL 5m, dispatch Job
└── Support/
    ├── Aturan.php                             # Validasi buka/tutup per lomba + fallback global
    └── Phone.php                              # Normalisasi nomor WA ke 628...
```

### Pengetatan Routing & Middleware (`routes/web.php` & `bootstrap/app.php`)
- **Rute Peserta:** Bungkus `/lomba/{lomba:slug}/daftar`, `/riwayat`, `/tagihan/{registration}/*`, dan unggah ulang berkas dengan `middleware(['auth', 'role:peserta'])`.
- **Rute Pengguna Login (Semua Role):** `/ganti-password` dan `/logout` dengan `middleware('auth')`.
- **Rute Berkas Privat:** `/registrasi/{registration}/berkas/{type}` melalui `FileAccessController` (peserta hanya milik sendiri; `admin`, `ketua`, `super_admin` dapat meninjau; cek `Storage::disk('local')->exists($path)` sebelum `download`/`response`, kembalikan `404` bila berkas fisik hilang).
- **Rute Webhook:** `POST /midtrans/webhook` (atau `/api/webhook/midtrans`) dikecualikan dari CSRF di `bootstrap/app.php`, divalidasi ketat dengan SHA-512 `signature_key`.

---

## 5. Desain Solusi untuk 6 Alur Kritis

### 5.1 Pembayaran Midtrans, Bayar Ulang, & Webhook Idempoten
Mengatasi bug `order_id` ganda dan kerentanan *race condition* pada `PesertaController.php`:

```text
[Peserta klik "Bayar" / "Bayar Ulang"]
   │
   ├─ Jika $registration->paidPayment()->exists() ──► Redirect ke Tagihan (sudah lunas)
   │
   ├─ Jika transaksi terakhir masih `menunggu` & belum kedaluwarsa & punya `snap_url`
   │     ──► Arahkan langsung ke `snap_url` yang sama (hindari duplikasi invoice)
   │
   └─ Jika belum ada transaksi ATAU transaksi terakhir `gagal` / `kedaluwarsa`
         ──► DB::transaction:
             1. Tandai transaksi lama (jika masih `menunggu` & lewat `expires_at`) = `kedaluwarsa`
             2. Buat baris Payment BARU dengan `order_id` unik:
                HC-{YYYYMMDDHis}-{reg_id}-{random4}
             3. Panggil MidtransService::createSnapTransaction() (timeout 15d + try-catch)
             4. Simpan `snap_token` & `snap_url`, lalu redirect ke checkout
```

**Aturan Wajib di `MidtransWebhookController`:**
1. Verifikasi `hash_equals($expected, $signatureKey)` memakai `gross_amount` mentah dari payload Midtrans (`403` jika tidak valid).
2. Bungkus seluruh pembaruan dalam `DB::transaction()` dan kunci baris dengan `Payment::where('order_id', ...)->lockForUpdate()->firstOrFail()`.
3. **Idempotensi:** Jika `$payment->status === PaymentStatus::Lunas->value`, langsung kembalikan `200 OK` tanpa mengubah `paid_at` atau status.
4. **Pemetaan Status Akurat:**
   - `settlement`, atau `capture` dengan `fraud_status === 'accept'` → `lunas` (isi `paid_at = now()`).
   - `pending` → `menunggu`.
   - `expire` → `kedaluwarsa`.
   - `deny`, `cancel`, `failure`, atau `capture` dengan `fraud_status !== 'accept'` → `gagal`.
5. Simpan payload JSON ke `gateway_payload` dan catat transaksi ke `ActivityLogService`.
6. **Proteksi Link Grup WA:** View tagihan hanya merender `whatsapp_group_link` (prioritas: kolom `competitions.whatsapp_group_link`, *fallback* `settings.whatsapp_group`) apabila `$registration->paidPayment()->exists()` bernilai `true`.

---

### 5.2 Keamanan Akun, Perbaikan Bug `role`, & Manajemen Pengguna
- **Perbaikan `UserManagementController` (dulu `penggunaSimpan()`):**
  - Tetap jauhkan `role` dan `is_active` dari `User::$fillable` agar registrasi publik tidak rentan *mass-assignment*.
  - Saat Super Admin membuat/mengubah user, tetapkan secara eksplisit:
    `$user->role = $data['role']; $user->is_active = $data['is_active']; $user->save();`
  - Normalisasi nomor WA melalui `Phone::normalize($r->input('phone'))` sebelum validasi `unique:users,phone,{id}`.
- **Penangguhan Akun (`is_active`):**
  - Di `AuthController::login()` dan `RoleMiddleware`, tolak akses jika `!$user->is_active` (untuk login: tampilkan pesan *"Akun Anda sedang dinonaktifkan oleh panitia"*).
  - Di UI `pengelola/pengguna.blade.php`, tambahkan tombol **Edit** dan **Aktifkan/Nonaktifkan**; tombol Hapus hanya diizinkan bila user belum memiliki `registrations` dan bukan `super_admin`.

---

### 5.3 Autentikasi Lanjutan: Strategi Hybrid OTP WhatsApp Fonnte + Fallback
Menyatukan `rancangan.md` (OTP Fonnte otomatis) dengan fitur yang sudah diuji (`PasswordResetApprovalTest`):

| Alur | Mekanisme Utama (Fonnte Aktif) | Mekanisme Cadangan (Fonnte Belum Dikonfigurasi / Gangguan) |
| --- | --- | --- |
| **Lupa Password (`guest`)** | Input username/no WA → `OtpThrottleService` cek batas (60d cooldown, 5/jam, 10/hari, 15/menit per IP) → OTP 6 digit di-hash di Cache (`forgot_password_otp:{user_id}`, TTL 5 menit, maks 5 percobaan) → kirim asinkron via `SendWhatsAppOtpJob` (`ShouldBeEncrypted`) → pesan netral anti-enumerasi → verifikasi OTP & ganti password + hapus semua sesi aktif. | Jika `FONNTE_TOKEN` kosong/tidak aktif, pengguna tetap dapat mengajukan permohonan reset yang ditinjau Super Admin (`password_reset_requests`) dengan masa berlaku 6 jam terikat sesi browser. |
| **Ganti Password (`auth`)** | Input `current_password` + minta OTP ke `auth()->user()->phone` → verifikasi `current_password` + OTP di Cache (`password_change_otp:{user_id}`) → update password + regenerasi sesi + catat `activity_logs`. | Jika `FONNTE_TOKEN` kosong di lingkungan lokal/dev, cukup validasi `current_password` + konfirmasi password baru yang kuat (`Password::min(8)->letters()->numbers()`). |

- **Keamanan Log Fonnte (`SRS-NF-013`):** Ubah `Whatsapp.php` agar **tidak** mencatat `$res->body()` penuh maupun isi pesan/kode OTP ke log; cukup catat HTTP status code dan kode error generik.

---

### 5.4 Verifikasi Admin, Unggah Ulang Berkas Peserta, & Manajemen Lomba
1. **Halaman Verifikasi Admin (`Admin/VerificationController`):**
   - Tampilkan detail setiap pendaftaran: `registration_code`, nama tim, **daftar seluruh anggota beserta tautan preview/unduh KTM** (`route('peserta.berkas', [$reg, $member->id])`), **tautan unduh karya desain** (jika `needs_artwork`), status pembayaran (`lunas`/`menunggu`/`gagal`/`kedaluwarsa`), serta catatan penolakan sebelumnya.
   - Saat Admin klik Setujui/Tolak: simpan `file_status`, `note` (wajib diisi saat `ditolak`), `verified_by = auth()->id()`, `verified_at = now()`, dan tulis ke `ActivityLogService`.
2. **Alur Perbaikan Berkas oleh Peserta:**
   - Di halaman Riwayat (`lomba/riwayat.blade.php`), tampilkan **dua lencana sekaligus**: status pembayaran (`payments`) dan status berkas (`file_status`), dengan *eager loading* `with(['competition', 'members', 'payment'])`.
   - Di halaman Detail/Tagihan (`peserta/tagihan.blade.php`), jika `file_status === 'ditolak'`, tampilkan kotak peringatan berisi `$registration->note` beserta form **Unggah Ulang Berkas** (mengganti KTM/karya yang ditolak, menghapus file lama di `local` disk, dan mereset `file_status` ke `menunggu`).
3. **Manajemen Lomba (`Admin/CompetitionController`):**
   - Tambahkan UI **Edit Lomba** (modal atau halaman terpisah) yang memanfaatkan rute `PUT /pengelola/lomba/{lomba}`.
   - Sediakan input `description`, `whatsapp_group_link`, `registration_start`, dan `registration_end` yang kini cocok dengan kolom database.
   - Perbarui `Aturan::tolak()` agar mengecek `registration_start` / `registration_end` milik lomba tersebut lebih dulu, baru *fallback* ke `settings.deadline`.

---

### 5.5 Keuangan Bendahara & Monitoring Ketua Pelaksana
- **Bendahara (`Bendahara/FinanceController`):**
  - Bungkus `.filterbar` di `bendahara.blade.php` dengan `<form method="GET">` yang memiliki input `q` (nama peserta / `order_id` / `registration_code`), `lomba` (`competition_id`), dan `status` (`menunggu`, `lunas`, `gagal`, `kedaluwarsa`).
  - Tambahkan kartu ringkasan status `kedaluwarsa` dan `gagal`, tabel **Rekap Pemasukan per Cabang Lomba**, serta tombol **Ekspor CSV** (menggunakan `StreamedResponse` bawaan Laravel tanpa perlu library berat) yang mengikuti filter aktif.
- **Ketua Pelaksana (`Ketua/RecapController`):**
  - Tetap *read-only*, tambahkan kolom `Terverifikasi`, `Lunas`, dan `Sisa Kuota` pada tabel rekap per kategori, plus filter kategori & pencarian nama peserta.

---

### 5.6 Audit Trail, Antarmuka Vite/Tailwind, & Error Handling
- **`ActivityLogService::record(string $action, ?Model $subject = null, ?string $description = null, ?int $userId = null)`:**
  Dipanggil otomatis pada 8 event utama:
  1. Login & Logout (`AuthController`)
  2. Registrasi akun & Ganti/Reset Password
  3. Pendaftaran lomba & unggah ulang berkas
  4. Webhook Midtrans (perubahan status pembayaran)
  5. Verifikasi berkas Admin (`disetujui` / `ditolak`)
  6. CRUD & toggle kategori lomba
  7. CRUD, ubah role, & aktif/nonaktif pengguna
  8. Perubahan pengaturan sistem & persetujuan reset password
- **Frontend Terkelola via Vite + Blade Components:**
  - Pertahankan identitas visual gelap-editorial khas HIMASI-Cup (`Barlow` / `Barlow Condensed`, aksen emas `#d8ae5b`) atau gunakan konfigurasi tema di `resources/css/app.css` yang dikompilasi via `@vite(['resources/css/app.css', 'resources/js/app.js'])`—menggantikan ~225 baris inline `<style>` di `layouts/app.blade.php` agar aset ter-cache browser.
  - Ekstrak komponen Blade: `<x-status-badge :status="..." />`, `<x-stat-card title="..." :value="..." />`, `<x-table-wrapper>`, `<x-alert />`, dan `<x-otp-countdown :seconds="60" />`.
  - Tambahkan penanda menu aktif (`class="{{ request()->routeIs(...) ? 'active' : '' }}"`) pada sidebar pengelola.
- **Halaman Error Kustom (`SRS-NF-010`):**
  Buat `resources/views/errors/403.blade.php`, `404.blade.php`, dan `500.blade.php` menggunakan layout konsisten dengan tombol kembali ke beranda/dashboard.

---

## 6. Matriks Pemenuhan Kebutuhan Non-Fungsional (`SRS-NF-001` s.d. `014`)

| Kode SRS | Target Kebutuhan | Solusi Konkret dalam Rancangan Terpadu |
| --- | --- | --- |
| **SRS-NF-001** | Autentikasi kuat & RBAC ketat | Hashing Bcrypt/Argon2id, perbaikan bug `role` di CRUD user, validasi `is_active` di login & middleware, proteksi rute peserta dengan `role:peserta`. |
| **SRS-NF-002** | Keamanan input, CSRF, & webhook | Blade `{{ }}`, Eloquent/FormRequest, `@csrf`, validasi SHA-512 `signature_key` + `hash_equals` di `MidtransWebhookController`. |
| **SRS-NF-003** | Privasi berkas & link grup WA | Berkas di `storage/app/private`, akses lewat `FileAccessController` (+ `Storage::exists()`), link WA per lomba hanya dirender saat `paidPayment` ada. |
| **SRS-NF-004** | Integritas data & transaksi | `DB::transaction()` + `lockForUpdate()` saat pendaftaran kuota dan webhook, idempotensi status `lunas`, unique `(user_id, competition_id)`, record baru saat *Bayar Ulang*. |
| **SRS-NF-005** | Performa & skalabilitas query | Eager loading menyeluruh (`with([...])`), indeks DB pada kolom filter/status, dan `paginate(15)`–`paginate(20)`. |
| **SRS-NF-006** | Responsif *mobile-first* | Kompilasi CSS via Vite/Tailwind, drawer mobile, tabel dengan `.table-wrap` (`overflow-x-auto`), dan komponen Blade konsisten. |
| **SRS-NF-007** | Jejak audit (*audit trail*) | `ActivityLogService` mencatat 8 aksi kritikal + `subject_type`, `subject_id`, `ip_address`, `user_agent` serta `verified_by`/`verified_at`. |
| **SRS-NF-008** | Kemudahan pemeliharaan kode | Pemecahan `PengelolaController` per peran, `FormRequest`, PHP `Enums`, `Services`, dan `Jobs`. |
| **SRS-NF-009** | Validasi berkas unggahan | Validasi `mimes:jpg,jpeg,png,pdf` dan batas ukuran (KTM maks 2 MB, karya maks 5–10 MB) di `FormRequest`, termasuk saat unggah ulang berkas. |
| **SRS-NF-010** | Ketahanan terhadap kegagalan | `try-catch` & `timeout` pada HTTP Midtrans/Fonnte, alur **Bayar Ulang** fungsional, serta halaman error `403`, `404`, `500`. |
| **SRS-NF-011** | Kerahasiaan kode OTP | OTP 6 digit di-hash (`Hash::make`) dalam Cache TTL 5 menit, sekali pakai, tidak pernah ditulis ke log atau dikembalikan ke input form. |
| **SRS-NF-012** | Perlindungan *brute-force* OTP | `OtpThrottleService` (jeda 60d, maks 5/jam, 10/hari per nomor, 15/menit per IP, maks 5 salah verifikasi) + `<x-otp-countdown>`. |
| **SRS-NF-013** | Pengiriman WA asinkron & aman | `SendWhatsAppOtpJob` (`ShouldQueue`, `ShouldBeEncrypted`, `timeout(10)`, `retry(2, 200)`), log hanya menyimpan status HTTP & kode error. |
| **SRS-NF-014** | Standarisasi nomor WhatsApp | `Phone::normalize()` wajib dipanggil pada registrasi publik, CRUD pengguna oleh Super Admin, dan permintaan OTP. |

---

## 7. Rencana Implementasi Bertahap & Verifikasi

### Tahap 1 — Stabilisasi Kritis, Pembersihan Ruang Lingkup, & Keamanan (Prioritas Utama)
- [x] Buat migrasi aditif & pembersihan: tambah kolom/indeks baru di `users`, `competitions`, `registrations`, `payments`, `activity_logs`, serta hapus tabel `match_results` (beserta model, rute `/live-status` & `/pengelola/pertandingan`, tampilan scoreboard, menu sidebar, dan `MatchResultSeeder`).
- [x] Perbaiki bug `role`, `Phone::normalize()`, validasi unik `phone`, dan tambah `is_active` + Edit pada manajemen pengguna.
- [x] Perbaiki alur **Bayar Ulang** (buat record `Payment` baru dengan `order_id` baru) dan perkuat **Webhook Midtrans** (`lockForUpdate`, idempoten, `fraud_status`, `kedaluwarsa`, `gateway_payload`, `timeout` + `try-catch`).
- [x] Tampilkan daftar anggota tim & tautan preview/unduh berkas di Verifikasi Admin + cek `Storage::exists()` di `FileAccessController`.
- [x] Terapkan `role:peserta` pada rute pendaftaran/tagihan peserta.

### Tahap 2 — Kelengkapan Operasional & Autentikasi
- [x] Aktifkan filter pencarian/lomba/status + rekap per cabang + ekspor Excel pada Dashboard Bendahara.
- [x] Tambahkan form **Edit Lomba** serta dukungan `description`, `whatsapp_group_link`, dan jadwal pendaftaran per cabang lomba.
- [x] Tampilkan status pembayaran di Riwayat Peserta, catatan penolakan (`note`), dan fitur **Unggah Ulang Berkas** saat berkas ditolak.
- [x] Implementasikan fitur **Ganti Password** (`auth`) dan aktifkan `WhatsAppOtpService` + `OtpThrottleService` + `SendWhatsAppOtpJob` (dengan *fallback* persetujuan Super Admin bila Fonnte nonaktif).

### Tahap 3 — Refactoring Arsitektur, Audit, UI, & Pengujian
- [x] Implementasikan `ActivityLogService` di seluruh 8 titik aksi kritikal + halaman log berpaginasi di Super Admin.
- [x] Refactor `PengelolaController` menjadi controller per peran + `Enums` + `FormRequest` + `Services`.
- [x] Pindahkan inline CSS ke Vite (`resources/css/app.css`), buat Blade Components reusable, aktifkan *active sidebar state*, dan buat halaman error `403`, `404`, `500`.
- [x] Tambahkan *Feature Tests* PHPUnit untuk:
  - Registrasi & pembatasan kuota serentak.
  - Bayar Ulang menghasilkan `order_id` baru & Webhook Midtrans idempoten (uji *replay* webhook `settlement`, `capture` fraud deny, `expire`, signature salah).
  - Pembuatan akun dengan role `admin`/`bendahara`/`ketua` oleh Super Admin & penolakan login akun `is_active = false`.
  - Verifikasi berkas Admin (termasuk pencatatan `verified_by` & unduh berkas privat berotorisasi) serta unggah ulang berkas ditolak.
  - Filter Bendahara, ekspor CSV, Ganti Password, dan throttling OTP.
