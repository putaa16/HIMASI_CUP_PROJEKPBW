# Analisis Kelemahan & Rencana Optimasi Sistem HIMASI-Cup

Dokumen ini membandingkan implementasi sistem **HIMASI-Cup** saat ini terhadap acuan arsitektur dan spesifikasi pada [`rancangan.md`](rancangan.md) (`SRS-F-001` s.d. `SRS-F-029` serta `SRS-NF-001` s.d. `SRS-NF-014`). Analisis didasarkan langsung pada kode sumber, skema basis data, rute, dan antarmuka yang berjalan saat ini.

---

## 1. Ringkasan Kesenjangan Utama (Gap Overview)

| Area | Acuan di `rancangan.md` | Kondisi Sistem Saat Ini | Tingkat Dampak |
| --- | --- | --- | --- |
| **Pembayaran & Bayar Ulang** | Record transaksi baru (`order_id` baru) saat Bayar Ulang; webhook `lockForUpdate` + idempoten + cek `fraud_status` + pisah `failed`/`expired`. | `PesertaController::bayar()` memakai ulang `order_id` lama saat gagal (ditolak Midtrans); webhook tanpa `lockForUpdate` & belum idempoten. | **Kritis** |
| **Manajemen Pengguna & RBAC** | Super Admin dapat CRUD akun, ubah peran, dan nonaktifkan akun (`is_active`); rute peserta dibatasi `role:peserta`. | Bug mass-assignment pada `User::$fillable` membuat `role` selalu tersimpan `peserta` saat tambah user; tidak ada `is_active` & edit user; rute pendaftaran belum pakai `role:peserta`. | **Kritis** |
| **Verifikasi Berkas Admin** | Admin dapat meninjau/mengunduh berkas privat, melihat detail anggota, serta tercatat `verified_by` & `verified_at`. | Halaman `pengelola/pendaftar.blade.php` tidak menampilkan tautan unduh KTM/karya dan daftar anggota; peserta tidak melihat alasan penolakan atau bisa unggah ulang. | **Tinggi** |
| **Keuangan Bendahara** | Filter/pencarian transaksi, pembedaan status `pending`/`paid`/`failed`/`expired`, dan rekap laporan keuangan. | Filter pencarian & status di `bendahara.blade.php` hanya HTML statis tanpa `<form>` dan tanpa query di controller; belum ada ekspor/rekap laporan. | **Tinggi** |
| **Autentikasi & OTP Fonnte** | Lupa Password (`guest`) & Ganti Password (`auth`) memakai OTP WA Fonnte via Queue (`ShouldBeEncrypted`) + throttling berlapis. | Fitur Ganti Password belum ada; Lupa Password diubah ke persetujuan manual Super Admin; `Whatsapp.php`, `Otp.php`, dan tabel `password_otps` menjadi *dead code*. | **Tinggi** |
| **Audit Trail (`activity_logs`)** | Mencatat login/logout, reset/ganti password, CRUD lomba, verifikasi berkas, ubah role, dan webhook beserta `ip_address` & `user_agent`. | Hanya mencatat 1 aksi (`pertandinganSimpan`); kolom `subject_type`, `subject_id`, `ip_address`, `user_agent` belum ada. | **Menengah** |
| **Konfigurasi Lomba** | Link grup WA, jadwal buka-tutup, deskripsi, dan ketentuan diatur per kategori lomba. | Link grup WA & batas pendaftaran masih global di `settings`; form Edit lomba tidak ada di UI; validasi `description` memicu error SQL karena kolom tidak ada. | **Menengah** |
| **Arsitektur MVC & Database** | Controller dipisah per role, `FormRequest`, `Services`, `Enums`, `Jobs`, serta indeks & constraint unik di MySQL. | Semua fitur panitia menumpuk di `PengelolaController` (223 baris), tanpa `FormRequest`/`Enum`/`Service`; kurang indeks & unique constraint DB. | **Menengah** |
| **Antarmuka & Error Handling** | Tailwind CSS via Vite, 3 layout terpisah, Blade Components reusable, dan halaman error kustom (`403`, `404`, `500`). | Inline `<style>` ~225 baris di satu file `layouts/app.blade.php` (Tailwind di `package.json` tidak dipakai); belum ada halaman error kustom. | **Rendah–Menengah** |

> **Catatan Kelebihan Sistem Saat Ini:** Sistem sudah memiliki modul **Live Pertandingan / Scoreboard** (`match_results` & endpoint `/live-status`) yang tidak tercantum di `rancangan.md`. Fitur ini layak dipertahankan dan diintegrasikan ke arsitektur yang lebih rapi.

---

## 2. Rincian Kelemahan & Rekomendasi Optimasi

### A. Pembayaran Midtrans & Alur Bayar Ulang (`SRS-F-011`–`014`, `SRS-NF-002`, `SRS-NF-004`, `SRS-NF-010`)

**Kelemahan yang ditemukan:**
1. **Alur "Bayar Ulang" gagal secara teknis di Midtrans (`app/Http/Controllers/PesertaController.php:19-54`):**
   Saat pembayaran sebelumnya berstatus `gagal`, `$payment = $registration->payment ?: Payment::create(...)` tetap mengambil baris `Payment` yang lama beserta `order_id` yang sama. Midtrans menolak pembuatan Snap Token baru jika `order_id` sudah pernah digunakan atau kedaluwarsa.
2. **Webhook rentan *race condition* dan belum idempoten (`PesertaController.php:66-96`):**
   - Query `Payment::where('order_id', ...)->firstOrFail()` dilakukan di luar `DB::transaction()` tanpa `lockForUpdate()`.
   - Belum ada pengecekan idempotensi (jika status sudah `lunas`, webhook ulangan tetap menimpa `paid_at` atau bahkan berpotensi mengubah status jika notifikasi datang tidak berurutan).
   - Status `capture` langsung dianggap `lunas` tanpa memeriksa `fraud_status === 'accept'` (untuk transaksi kartu kredit).
   - Status `expire` disatukan menjadi `gagal`, sehingga Bendahara tidak dapat membedakan transaksi gagal (`failed`) vs kedaluwarsa (`expired`).
   - Payload lengkap dari gateway (`gateway_payload`) tidak disimpan untuk kebutuhan audit sengketa pembayaran.
3. **Tidak ada penanganan error jaringan ke API Midtrans:**
   Pemanggilan `Http::withBasicAuth(...)->post(...)` di `bayar()` belum menggunakan `timeout()` maupun blok `try-catch`, sehingga gangguan koneksi Midtrans akan memunculkan galat HTTP 500 ke peserta.

**Optimasi yang perlu dilakukan:**
- Pisahkan integrasi ke `App\Services\MidtransService` dengan `timeout(15)` dan `try-catch` yang mengembalikan pesan ramah pengguna.
- Saat tombol **Bayar Ulang** ditekan pada transaksi `gagal`/`kedaluwarsa`, buat baris **baru** di tabel `payments`/`transactions` dengan `order_id` unik baru agar riwayat percobaan gagal tetap terjaga bagi Bendahara.
- Di `MidtransWebhookController`: bungkus pencarian dan pembaruan dalam `DB::transaction()` dengan `lockForUpdate()`, langsung kembalikan HTTP `200` bila status sudah `lunas`, validasi `fraud_status === 'accept'` untuk `capture`, pisahkan status `expired` dari `failed`, simpan `gateway_payload` (JSON), dan catat perubahan ke `activity_logs`.

---

### B. Keamanan Akun, RBAC, dan Manajemen Pengguna (`SRS-F-004`–`007`, `SRS-F-024`, `SRS-F-027`–`029`, `SRS-NF-001`)

**Kelemahan yang ditemukan:**
1. **Bug kritis pembuatan akun pengelola (`app/Models/User.php:7` & `PengelolaController.php:160-171`):**
   `$fillable` pada model `User` hanya berisi `['name', 'phone', 'username', 'password']` tanpa `'role'`. Akibatnya, saat Super Admin menambah akun `admin`, `bendahara`, atau `ketua` melalui `User::updateOrCreate(...)`, field `role` dibuang oleh mass-assignment protection dan pengguna baru **selalu menjadi `peserta`**.
2. **Validasi dan normalisasi nomor HP tidak konsisten pada CRUD Pengguna:**
   `penggunaSimpan()` tidak memanggil `Phone::normalize()` dan tidak memeriksa aturan `unique:users,phone`. Jika Super Admin memasukkan nomor berawalan `08...` atau nomor duplikat, data tidak seragam dengan format `628...` atau memicu error SQL.
3. **Tidak ada fitur Edit Pengguna & Nonaktifkan Akun (`is_active`):**
   Di `resources/views/pengelola/pengguna.blade.php`, Super Admin hanya bisa menambah atau menghapus akun. Menghapus user yang sudah memiliki pendaftaran bahkan akan gagal karena *foreign key constraint* di `registrations.user_id` tidak memakai `cascadeOnDelete` maupun *soft delete*. Selain itu, belum ada mekanisme `is_active` untuk menangguhkan akun tanpa menghilangkan jejak historis.
4. **Pembatasan peran rute peserta masih longgar (`routes/web.php:14-22`):**
   Rute `/lomba/{lomba:slug}/daftar`, `/riwayat`, dan `/tagihan/{registration}` hanya dilindungi `middleware('auth')` tanpa `role:peserta`, sehingga akun pengelola masih bisa mengakses form pendaftaran lomba.
5. **Ketidaksinkronan nama role:**
   `rancangan.md` menetapkan `ketua_pelaksana`, sedangkan implementasi memakai `ketua`. Perlu diseragamkan menggunakan PHP Enum (`UserRole`).

**Optimasi yang perlu dilakukan:**
- Tetapkan `role` secara eksplisit (`$user->role = $data['role']`) di controller khusus Super Admin (tetap menjaga `role` di luar `$fillable` agar aman dari mass-assignment di registrasi publik).
- Normalisasi `phone` lewat `Phone::normalize()` dan tambahkan validasi unik pada `penggunaSimpan()`.
- Tambahkan kolom `is_active` (boolean, default `true`) pada `users`, cek status aktif saat login, serta sediakan tombol **Edit Peran** dan **Aktifkan/Nonaktifkan** di halaman manajemen pengguna.
- Terapkan `middleware(['auth', 'role:peserta'])` khusus untuk rute pendaftaran dan pembayaran peserta.

---

### C. Autentikasi Lanjutan & Integrasi OTP WhatsApp Fonnte (`SRS-F-027`–`029`, `SRS-NF-011`–`014`)

**Kelemahan yang ditemukan:**
1. **Fitur Ganti Password (untuk pengguna login) belum diimplementasikan (`SRS-F-029`):**
   Tidak ada halaman, rute, maupun controller bagi peserta atau panitia yang sudah login untuk mengganti kata sandinya secara mandiri.
2. **Alur Lupa Password menyimpang dari `rancangan.md` dan meninggalkan *dead code*:**
   - Saat ini Lupa Password memakai antrean persetujuan manual Super Admin (`password_reset_requests`). Hal ini berisiko menjadi *bottleneck* saat hari-H pendaftaran ramai jika Super Admin tidak sedang online.
   - File `app/Services/Whatsapp.php`, `app/Support/Otp.php`, dan tabel `password_otps` sudah dibuat tetapi tidak terhubung ke rute mana pun.
3. **Kelemahan keamanan pada `app/Services/Whatsapp.php`:**
   - Pengiriman masih sinkron (menghambat respons HTTP jika Fonnte lambat), belum menggunakan Queue Job (`SendWhatsAppOtpJob` dengan `ShouldQueue` + `ShouldBeEncrypted` + `retry(2, 200)`).
   - Baris `Log::warning('Fonnte gagal: '.$res->body())` berpotensi membocorkan detail respons API ke file log (`SRS-NF-013` membatasi log hanya ke status HTTP dan kode error).
   - Belum ada `OtpThrottleService` untuk batas berlapis (cooldown 60 detik, batas per jam, batas harian per nomor, batas per IP).

**Optimasi yang perlu dilakukan:**
- Implementasikan fitur **Ganti Password** (memvalidasi `current_password`, OTP, dan konfirmasi password baru, lalu regenerasi sesi).
- Satukan mekanisme OTP pada `WhatsAppOtpService` + `OtpThrottleService` + `SendWhatsAppOtpJob` (dengan hashing OTP di Cache TTL 5 menit) untuk Lupa Password dan Ganti Password; atau jika mekanisme persetujuan Super Admin ingin dipertahankan sebagai *fallback* saat kuota Fonnte habis, dokumentasikan keduanya secara jelas dan hapus kode/tabel yang tidak terpakai.

---

### D. Operasional Verifikasi Admin, Keuangan Bendahara, & Manajemen Lomba (`SRS-F-015`–`023`)

**Kelemahan yang ditemukan:**
1. **Admin tidak dapat memeriksa berkas peserta di halaman Verifikasi (`resources/views/pengelola/pendaftar.blade.php`):**
   - Tabel verifikasi tidak menyediakan tautan ke rute `peserta.berkas` untuk melihat/mengunduh KTM setiap anggota tim maupun berkas karya desain, dan tidak menampilkan daftar nama anggota tim. Akibatnya Admin harus menyetujui/menolak tanpa melihat dokumen.
   - `PesertaController::file()` tidak mengecek `Storage::exists($path)` dan tidak menangani kondisi `$path === null`, sehingga rawan error `500`.
   - Tidak ada mekanisme bagi peserta untuk melihat alasan penolakan (`$registration->note`) di `riwayat.blade.php` / `tagihan.blade.php` maupun mengunggah ulang berkas yang ditolak.
2. **Filter Bendahara tidak berfungsi dan laporan belum tersedia (`bendahara.blade.php` & `PengelolaController::bendahara()`):**
   - Input pencarian dan dropdown status pada `bendahara.blade.php` hanya berupa elemen HTML tanpa `<form>`, tanpa atribut `name`, dan tanpa logika filter di controller.
   - Belum tersedia rekap pendapatan per cabang lomba maupun fitur ekspor laporan (CSV/PDF) sesuai `SRS-F-020`.
3. **Bug & keterbatasan Manajemen Lomba (`PengelolaController::lombaSimpan()` & `lomba.blade.php`):**
   - Validasi di `lombaSimpan()` menerima `'description' => 'nullable'`, padahal kolom `description` **tidak ada** di tabel `competitions`. Jika field ini terisi, `Competition::updateOrCreate()` akan gagal dengan SQL error.
   - Halaman `lomba.blade.php` tidak menyediakan antarmuka untuk **Edit** data lomba yang sudah ada (meski rutenya sudah didefinisikan di `web.php`).
   - **Link Grup WhatsApp** dan **batas waktu pendaftaran (`deadline`)** masih bersifat global di tabel `settings`, bukan per cabang lomba (`competitions.whatsapp_group_link`, `registration_start`, `registration_end`). Padahal di lapangan, setiap cabang lomba (Futsal, Mobile Legends, Badminton, Catur, Desain) memerlukan grup WA dan jadwal tersendiri.
4. **Riwayat Peserta belum menampilkan status pembayaran (`lomba/riwayat.blade.php`):**
   Peserta hanya melihat status berkas (`file_status`) pada daftar riwayat, belum langsung melihat status pembayaran (`lunas`/`menunggu`/`gagal`) sebelum membuka halaman tagihan.

**Optimasi yang perlu dilakukan:**
- Tambahkan halaman/modal detail pendaftaran bagi Admin yang menampilkan seluruh anggota tim, tombol preview/unduh KTM & karya (dengan validasi `Storage::exists()`), catatan penolakan, serta jejak `verified_by` dan `verified_at`.
- Tampilkan alasan penolakan (`note`) dan fitur **Unggah Ulang Berkas** di sisi peserta apabila status berkas `ditolak`.
- Aktifkan filter pencarian, kategori lomba, dan status transaksi di `PengelolaController::bendahara()`, lengkap dengan ringkasan per kategori dan tombol ekspor CSV/Excel.
- Tambahkan kolom `description`, `whatsapp_group_link`, `registration_start`, dan `registration_end` ke tabel `competitions`, serta sediakan form **Edit Lomba** di `lomba.blade.php`.

---

### E. Audit Trail, Observabilitas, & Penanganan Error (`SRS-F-026`, `SRS-NF-007`, `SRS-NF-010`)

**Kelemahan yang ditemukan:**
1. **Cakupan `activity_logs` sangat sempit:**
   Saat ini hanya `PengelolaController::pertandinganSimpan()` yang menulis ke `activity_logs`. Aktivitas kritikal seperti login/logout, pendaftaran lomba, verifikasi berkas, perubahan status pembayaran via webhook, CRUD lomba, CRUD pengguna/role, dan persetujuan reset password tidak tercatat.
2. **Metadata audit tidak lengkap:**
   Tabel `activity_logs` hanya memiliki `user_id`, `action`, `description`, `timestamps` — belum mencatat `subject_type`, `subject_id`, `ip_address`, dan `user_agent` untuk penelusuran insiden keamanan.
   Dashboard Super Admin (`superadmin.blade.php`) juga hanya menampilkan 10 log terbaru tanpa nama pelaku (`user`), filter, atau paginasi.
3. **Belum ada halaman error kustom (`resources/views/errors/`):**
   Ketika terjadi `403 Forbidden`, `404 Not Found`, atau `500 Server Error`, pengguna melihat tampilan error bawaan Laravel yang tidak konsisten dengan tema HIMASI-Cup.

**Optimasi yang perlu dilakukan:**
- Buat `App\Services\ActivityLogService` untuk mencatat setiap aksi penting secara seragam beserta `subject_type`, `subject_id`, `ip_address`, dan `user_agent`.
- Sediakan halaman khusus log aktivitas berpaginasi dengan filter aktor dan jenis aksi di dashboard Super Admin.
- Buat template `resources/views/errors/403.blade.php`, `404.blade.php`, dan `500.blade.php`.

---

### F. Arsitektur Kode, Basis Data, & Frontend (`SRS-NF-005`, `SRS-NF-006`, `SRS-NF-008`)

**Kelemahan yang ditemukan:**
1. **Fat Controller & minim pemisahan tanggung jawab:**
   `PengelolaController` menangani 4 peran sekaligus (Admin, Bendahara, Ketua, Super Admin) dalam 1 file (223 baris). Validasi ditulis inline di controller tanpa `FormRequest`, dan nilai status (`'menunggu'`, `'lunas'`, `'disetujui'`, `'berlangsung'`) ditulis sebagai *magic strings* tanpa PHP `Enum`.
2. **Integritas & performa basis data:**
   - Tabel `registrations` belum memiliki *unique index* gabungan `(user_id, competition_id)` di level database (hanya mengandalkan pengecekan kode di `LombaController::store()`).
   - Kolom yang sering dipakai untuk filter/rekap (`users.role`, `registrations.file_status`, `payments.status`, `match_results.status`, `match_results.scheduled_at`) belum diberi indeks.
   - `registrations` belum memiliki `registration_code` unik (misalnya `HCUP-2026-0001`) untuk memudahkan identifikasi cepat saat daftar ulang di lokasi.
   - `LombaController::riwayat()` belum melakukan *eager loading* relasi `payment`.
3. **Pengelolaan CSS & Layout Frontend:**
   - Seluruh CSS (~225 baris) ditulis inline di dalam `resources/views/layouts/app.blade.php` sehingga tidak ter-cache oleh browser dan sulit dipelihara, padahal `tailwindcss` v4 + Vite sudah terpasang di `package.json`.
   - Menu sidebar di `layouts/app.blade.php` belum menandai tautan aktif (`class="active"`).
   - Versi framework pada `rancangan.md` tertulis Laravel 13, sedangkan proyek menggunakan **Laravel 12** (`composer.json`). Perlu diselaraskan agar dokumentasi konsisten.

**Optimasi yang perlu dilakukan:**
- Pecah `PengelolaController` menjadi controller per peran (`Admin/`, `Bendahara/`, `KetuaPelaksana/`, `SuperAdmin/`) disertai `FormRequest` dan `Enums` (`UserRole`, `PaymentStatus`, `VerificationStatus`, `MatchStatus`).
- Buat migrasi baru untuk menambahkan indeks performa, *unique constraint* `(user_id, competition_id)`, `registration_code`, `verified_by`/`verified_at`, `is_active`, serta kolom per-lomba di `competitions`.
- Pindahkan styling dari inline `<style>` ke file aset terkompilasi via Vite (`resources/css/app.css`) dan ekstrak komponen Blade reusable (`<x-status-badge>`, `<x-stat-card>`, `<x-table-wrapper>`).

---

## 3. Peta Jalan Prioritas Perbaikan (Roadmap)

### Fase 1 — Perbaikan Kritis (Keamanan & Fungsionalitas Inti)
1. Perbaiki bug `role` mass-assignment & normalisasi nomor HP pada `PengelolaController::penggunaSimpan()`.
2. Perbaiki alur **Bayar Ulang** agar membuat record pembayaran baru dengan `order_id` baru, serta amankan **Webhook Midtrans** dengan `lockForUpdate()`, idempotensi, cek `fraud_status`, pembedaan `expired`, dan `try-catch` API.
3. Tampilkan tautan unduh berkas KTM/karya dan daftar anggota tim pada halaman Verifikasi Admin (`pendaftar.blade.php`), plus validasi `Storage::exists()` di `PesertaController::file()`.
4. Batasi rute pendaftaran/tagihan peserta dengan `role:peserta`.

### Fase 2 — Kelengkapan Fitur Operasional & Keamanan Akun
1. Aktifkan filter & pencarian Bendahara + fitur ekspor laporan keuangan.
2. Tambahkan halaman/form **Edit Lomba**, **Edit Pengguna**, status `is_active`, dan perbaiki kolom `description` + `whatsapp_group_link` per cabang lomba.
3. Implementasikan fitur **Ganti Password** serta selesaikan integrasi OTP WhatsApp Fonnte berbasis Queue (`SendWhatsAppOtpJob` + `OtpThrottleService`) — atau bersihkan *dead code* jika menggunakan alur lain.
4. Tampilkan catatan penolakan & fitur unggah ulang berkas bagi peserta yang berkasnya ditolak.

### Fase 3 — Optimasi Arsitektur, Audit, & Performa
1. Implementasikan `ActivityLogService` untuk seluruh aksi penting beserta `ip_address`, `user_agent`, `subject_type`, dan `subject_id`.
2. Refactor `PengelolaController` menjadi controller per role + `FormRequest` + `Enums` + `Service Layer`.
3. Tambahkan indeks database, *unique constraint* `(user_id, competition_id)`, `registration_code`, dan halaman error kustom (`403`, `404`, `500`).
4. Migrasikan inline CSS ke Vite/Tailwind CSS dengan Blade Components reusable dan lengkapi *automated feature tests* untuk pendaftaran, pembayaran/webhook, verifikasi, dan RBAC.
