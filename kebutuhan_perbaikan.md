# Evaluasi & Kebutuhan Perbaikan Dokumen SRS dan Use Case Diagram — HIMASI-Cup

Dokumen ini merupakan hasil peninjauan kesesuaian antara **dokumen SRS Fungsional (`SRS-F-001` s.d. `SRS-F-026`)**, **Use Case Diagram (`USE CASE DIAGRAM HIMASI CUP - PENDAFTARAN`)**, dan **implementasi aktual Sistem Informasi Pendaftaran HIMASI-Cup** saat ini.

---

## 1. Ringkasan Hasil Evaluasi

Secara garis besar, alur inti pendaftaran, pembayaran, verifikasi, keuangan, rekap ketua, dan pengawasan pada SRS dan Use Case Diagram **sudah berada di jalur yang tepat (~75% sesuai)**. Namun, terdapat **empat kelompok perbaikan penting** agar dokumentasi benar-benar selaras dengan sistem yang berjalan dan memenuhi standar rekayasa perangkat lunak:

| Area Evaluasi | Status Saat Ini | Hal yang Perlu Diperbaiki / Ditambahkan |
| --- | --- | --- |
| **SRS Fungsional (`SRS-F`)** | Tercakup `SRS-F-001` s.d. `SRS-F-026` | Beberapa deskripsi perlu disempurnakan (status `kedaluwarsa`, ekspor CSV/Excel, kuota & jadwal per lomba, *read-only* Ketua, aktivasi akun), serta perlu penambahan **`SRS-F-027` s.d. `SRS-F-033`** (OTP WhatsApp, Lupa/Ganti Password, Unggah Ulang Berkas, Akses Berkas Privat, Pengaturan Acara & Log Aktivitas, Kontak Panitia). |
| **SRS Non-Fungsional (`SRS-NF`)** | **Belum tersedia** pada dokumen lampiran | Wajib ditambahkan **`SRS-NF-001` s.d. `SRS-NF-014`** meliputi keamanan autentikasi/RBAC, keamanan input & webhook, privasi berkas & link WA, integritas transaksi, performa, responsivitas, audit trail, pemeliharaan kode, validasi unggahan, ketahanan error, dan keamanan OTP. |
| **Use Case Diagram** | Struktur dasar ada, namun terdapat typo & kesalahan relasi UML | Perbaiki 3 *typo* label, perbaiki relasi `«extend»`/`«include»` pada `Login`, `Logout`, dan `Registrasi Akun`, tambahkan aktor **WhatsApp Gateway (Fonnte)**, serta tambahkan use case yang belum tergambar agar 100% sinkron dengan SRS. |
| **Konsistensi `SRS-F-025` (Kelola Data Peserta)** | Tercantum di SRS & Use Case | Perlu diperjelas batasannya: di sistem saat ini Super Admin mengelola **akun peserta** di menu *Pengguna* dan **data pendaftaran/berkas peserta** di menu *Pendaftar & Berkas* (tidak ada form edit biodata pendaftaran terpisah). |

---

## 2. Evaluasi & Perbaikan SRS Fungsional (`SRS-F`)

### 2.1 Penyempurnaan pada `SRS-F-001` s.d. `SRS-F-026`

Berikut daftar penyesuaian deskripsi agar selaras dengan perilaku sistem aktual:

| Kode SRS | Aktor | Status | Revisi / Penyempurnaan yang Disarankan |
| --- | --- | --- | --- |
| `SRS-F-001` | Calon Peserta & Peserta | Sesuai | Sudah sesuai. Dapat menambahkan keterangan penayangan tanggal acara dan batas waktu pendaftaran. |
| `SRS-F-002` | Calon Peserta & Peserta | Sesuai | Sudah sesuai (menampilkan hanya cabang lomba yang berstatus aktif). |
| `SRS-F-003` | Calon Peserta & Peserta | Perlu Disempurnakan | Tambahkan bahwa halaman detail menampilkan deskripsi, biaya, kuota, jadwal buka-tutup per cabang, serta **tidak menampilkan tautan grup WhatsApp** di area publik. |
| `SRS-F-004` | Calon Peserta | Sesuai | Sudah sesuai. |
| `SRS-F-005` | Calon Peserta | Perlu Disempurnakan | Tambahkan validasi keunikan `username` & nomor WhatsApp, normalisasi nomor WA ke format `628...`, serta aturan kekuatan password (min. 8 karakter kombinasi huruf & angka). |
| `SRS-F-006` | Seluruh Pengguna | Perlu Disempurnakan | Tambahkan validasi status akun aktif (`is_active = true`); akun nonaktif ditolak login. |
| `SRS-F-007` | Seluruh Pengguna | Sesuai | Sudah sesuai (invalidasi sesi & regenerasi CSRF token saat logout). |
| `SRS-F-008` | Peserta | Perlu Disempurnakan | Tambahkan pengecekan status lomba aktif, jadwal buka-tutup, kuota tersedia, dan pencegahan pendaftaran ganda pada cabang yang sama. |
| `SRS-F-009` | Peserta | Perlu Disempurnakan | Perjelas bahwa sistem menyimpan data tim/anggota, berkas persyaratan privat (KTM & karya desain bila diwajibkan), menerbitkan kode pendaftaran unik (`HCUP-...`), dan membuat tagihan pembayaran berlaku 24 jam. |
| `SRS-F-010` | Peserta | Sesuai | Sudah sesuai (arahan pembayaran melalui Midtrans Snap). |
| `SRS-F-011` | Peserta | Perlu Disempurnakan | Perluas kondisi dari hanya *"pembayaran gagal"* menjadi **"pembayaran gagal atau kedaluwarsa (*expired*)"**, dan sebutkan bahwa opsi **Bayar Ulang** menerbitkan transaksi baru dengan `order_id` baru tanpa menghapus riwayat transaksi sebelumnya. |
| `SRS-F-012` | Peserta | Perlu Disempurnakan | Sebutkan bahwa tautan grup WhatsApp bersifat **per cabang lomba** (dengan *fallback* tautan global) dan hanya ditampilkan apabila status pembayaran sudah `lunas`. |
| `SRS-F-013` | Payment Gateway | Sesuai | Sudah sesuai (Midtrans Snap Checkout). |
| `SRS-F-014` | Payment Gateway | Perlu Disempurnakan | Tambahkan verifikasi tanda tangan digital (*signature key* SHA-512), pemrosesan idempoten pada transaksi lunas, pemetaan status (`menunggu`, `lunas`, `gagal`, `kedaluwarsa`), serta sinkronisasi status via API Midtrans. |
| `SRS-F-015` | Admin & Super Admin | Sesuai | Catatan: di sistem, Super Admin juga dapat mengakses Dashboard Admin. |
| `SRS-F-016` | Admin & Super Admin | Perlu Disempurnakan | Perjelas mencakup pengelolaan deskripsi, biaya, kuota, jumlah anggota min/maks, syarat karya desain, tautan grup WA per lomba, jadwal buka-tutup pendaftaran, serta status aktif/nonaktif. |
| `SRS-F-017` | Admin & Super Admin | Perlu Disempurnakan | Tambahkan kemampuan melihat/mengunduh berkas privat (KTM & karya), menyetujui/menolak berkas dengan catatan penolakan wajib saat ditolak, serta pencatatan verifikator dan waktu verifikasi. |
| `SRS-F-018` | Bendahara & Super Admin | Perlu Disempurnakan | Tambahkan ringkasan jumlah transaksi berstatus `menunggu`, `lunas`, `gagal`, dan `kedaluwarsa` beserta total pemasukan lunas. |
| `SRS-F-019` | Bendahara & Super Admin | Perlu Revisi | Perbaiki daftar status dari `(menunggu, berhasil/lunas, atau gagal)` menjadi **`(menunggu, lunas, gagal, atau kedaluwarsa)`** serta tambahkan filter pencarian, cabang lomba, dan status. |
| `SRS-F-020` | Bendahara & Super Admin | Perlu Disempurnakan | Tambahkan fitur **rekap pemasukan per cabang lomba** dan **ekspor laporan keuangan ke format CSV dan Excel (`.xls`)** mengikuti filter aktif. |
| `SRS-F-021` | Ketua Pelaksana & Super Admin | Perlu Disempurnakan | Tegaskan sifat akses **read-only** dilengkapi filter cabang lomba dan pencarian peserta. |
| `SRS-F-022` | Ketua Pelaksana & Super Admin | Perlu Disempurnakan | Sebutkan kolom rekap per kategori mencakup Total Pendaftar, Terverifikasi, Lunas, dan Sisa Kuota. |
| `SRS-F-023` | Ketua Pelaksana & Super Admin | Sesuai | Sudah sesuai (ringkasan total pemasukan lunas bersifat *read-only*). |
| `SRS-F-024` | Super Admin | Perlu Disempurnakan | Tambahkan fitur **aktifkan/nonaktifkan akun (`is_active`)** sebagai alternatif aman dari hapus pengguna. |
| `SRS-F-025` | Super Admin | Perlu Klarifikasi | Selaraskan deskripsi agar mencerminkan implementasi aktual: pemantauan & pengelolaan akun peserta serta verifikasi pendaftaran peserta (atau tambahkan modul edit registrasi bila memang diwajibkan). |
| `SRS-F-026` | Super Admin | Perlu Disempurnakan | Perjelas mencakup **halaman Log Aktivitas (Audit Trail)** berpaginasi & terfilter (berdasarkan kata kunci, pengguna, dan rentang tanggal) serta ringkasan statistik sistem. |

---

### 2.2 SRS Fungsional Baru yang Perlu Ditambahkan (`SRS-F-027` s.d. `SRS-F-033`)

Fitur-fitur berikut **sudah aktif di dalam sistem**, tetapi **belum tercantum** pada dokumen SRS Anda:

| Nomor SRS | Aktor | Deskripsi Kebutuhan Fungsional |
| --- | --- | --- |
| **SRS-F-027** | WhatsApp Gateway (Fonnte) | Sistem dapat mengirimkan kode OTP 6 digit secara asinkron ke nomor WhatsApp pengguna melalui layanan *WhatsApp Gateway* (Fonnte) untuk verifikasi keamanan akun. |
| **SRS-F-028** | Calon Peserta / Seluruh Pengguna (*Guest*) | Sistem menyediakan fitur **Lupa Password** untuk mengatur ulang kata sandi menggunakan verifikasi OTP WhatsApp, dilengkapi mekanisme cadangan berupa pengajuan permohonan reset ke Super Admin apabila layanan WhatsApp Gateway tidak aktif. |
| **SRS-F-029** | Seluruh Pengguna Terautentikasi | Sistem menyediakan fitur **Ganti Password** yang mewajibkan validasi kata sandi saat ini serta verifikasi OTP WhatsApp (atau *fallback* kata sandi saat ini bila gateway nonaktif). |
| **SRS-F-030** | Peserta | Sistem menyediakan halaman **Riwayat Pendaftaran** (menampilkan status berkas & status pembayaran) serta fitur **Unggah Ulang Berkas** beserta tampilan catatan penolakan apabila berkas ditolak oleh panitia. |
| **SRS-F-031** | Peserta, Admin, Ketua Pelaksana, Super Admin | Sistem menyediakan akses pratinjau (*preview*) dan unduh berkas persyaratan privat (KTM dan karya desain) secara terotorisasi sesuai peran (peserta hanya dapat mengakses berkas miliknya sendiri). |
| **SRS-F-032** | Super Admin | Sistem menyediakan fitur **Pengaturan Sistem Acara** (tanggal acara, batas pendaftaran global, kontak panitia, dan tautan grup WhatsApp global) serta fitur **Persetujuan/Penolakan Permohonan Reset Password** (berlaku 6 jam terikat sesi pemohon). |
| **SRS-F-033** | Calon Peserta & Peserta | Sistem dapat menampilkan halaman **Contact Person** yang memuat informasi kontak resmi panitia HIMASI-Cup. |

---

## 3. Penambahan SRS Non-Fungsional (`SRS-NF-001` s.d. `SRS-NF-014`)

Dokumen SRS yang dilampirkan **belum memuat Kebutuhan Non-Fungsional**. Tabel berikut disusun rapi sesuai standar SRS dan seluruhnya telah diterapkan pada sistem saat ini:

| Nomor SRS-NF | Kategori | Deskripsi Kebutuhan Non-Fungsional | Implementasi pada Sistem |
| --- | --- | --- | --- |
| **SRS-NF-001** | Keamanan Autentikasi & RBAC | Sistem harus mengamankan kata sandi dengan *hashing* kuat dan menegakkan pembatasan hak akses berbasis peran (*Role-Based Access Control*) serta status aktif akun pada setiap rute terlindungi. | Hashing Bcrypt/Argon2id Laravel, `RoleMiddleware`, `EnsureUserIsActive`, dan proteksi `role:peserta` pada rute pendaftaran & tagihan. |
| **SRS-NF-002** | Keamanan Input, CSRF, & Webhook | Sistem harus terlindungi dari XSS, SQL Injection, CSRF, serta pemalsuan notifikasi *Payment Gateway*. | Blade escaping `{{ }}`, Eloquent ORM + `FormRequest`, token `@csrf`, dan verifikasi SHA-512 `signature_key` menggunakan `hash_equals()` di `MidtransWebhookController`. |
| **SRS-NF-003** | Privasi Berkas & Tautan Grup | Berkas pendaftaran peserta (KTM & karya) tidak boleh dapat diakses langsung melalui URL publik, dan tautan grup WhatsApp hanya boleh ditampilkan kepada peserta yang telah lunas. | Penyimpanan di disk privat `local` (`storage/app/private`), akses lewat `FileAccessController` (dengan cek `Storage::exists()`), dan render tautan WA di server hanya jika `paidPayment` ada. |
| **SRS-NF-004** | Integritas Data & Transaksi | Sistem harus mencegah kelebihan kuota saat pendaftaran serentak, pendaftaran ganda, dan perubahan status ganda akibat *replay webhook*. | `DB::transaction()` + `lockForUpdate()`, *unique constraint* `(user_id, competition_id)`, pengecekan idempotensi status `lunas`, dan pembuatan record `Payment` baru saat *Bayar Ulang*. |
| **SRS-NF-005** | Performa & Skalabilitas Query | Daftar data besar (pendaftar, pembayaran, pengguna, log aktivitas) harus dimuat efisien tanpa masalah *N+1 query*. | *Eager loading* (`with([...])`), indeks basis data pada kolom pencarian/status/relasi, serta paginasi (`paginate(15)`–`paginate(20)`). |
| **SRS-NF-006** | Usability & Responsivitas | Antarmuka sistem harus responsif (*mobile-first*) untuk perangkat ponsel maupun desktop panitia. | CSS & JS dikelola melalui Vite + Tailwind CSS v4, menu navigasi mobile, tabel dengan pembungkus `overflow-x-auto`, dan komponen Blade seragam. |
| **SRS-NF-007** | Auditability (*Audit Trail*) | Sistem harus mencatat seluruh aktivitas kritikal beserta aktor, subjek, waktu, alamat IP, dan *user-agent*. | `ActivityLogService` mencatat 8 kelompok aksi kritikal ke tabel `activity_logs` yang dapat dipantau & difilter oleh Super Admin. |
| **SRS-NF-008** | Maintainability (*Pemeliharaan*) | Kode sumber harus terstruktur modular agar mudah dikembangkan dan diuji. | Pemisahan controller per peran, PHP `Enums`, `FormRequest`, lapisan `Services` (`MidtransService`, `WhatsAppOtpService`, `OtpThrottleService`, `ActivityLogService`), dan `Jobs`. |
| **SRS-NF-009** | Validasi Berkas Unggahan | Sistem harus membatasi tipe dan ukuran berkas unggahan untuk mencegah penyalahgunaan penyimpanan. | Validasi format `JPG/JPEG/PNG/PDF` dengan batas KTM maks. 2 MB dan karya desain maks. 10 MB saat daftar maupun unggah ulang. |
| **SRS-NF-010** | Reliabilitas & Penanganan Error | Sistem harus tetap stabil saat layanan eksternal gagal diakses dan menampilkan halaman galat yang informatif. | Penanganan `try-catch` & `timeout` pada panggilan HTTP Midtrans/Fonnte, fitur *Bayar Ulang*, serta halaman error kustom `403`, `404`, dan `500`. |
| **SRS-NF-011** | Kerahasiaan Kode OTP | Kode OTP harus bersifat rahasia, berumur pendek, sekali pakai, dan tidak boleh tersimpan dalam bentuk teks biasa maupun tercatat di log. | OTP 6 digit di-hash (`Hash::make`) pada Cache dengan TTL 5 menit, sekali pakai, dan tidak pernah ditulis ke file log. |
| **SRS-NF-012** | Perlindungan *Brute-Force* OTP | Permintaan dan percobaan verifikasi OTP harus dibatasi secara berlapis untuk mencegah *spam* dan *brute-force*. | `OtpThrottleService` (jeda 60 detik, maks. 5/jam per akun, 10/hari per nomor, 15/menit per IP, maks. 5 kali salah verifikasi) + komponen `<x-otp-countdown>`. |
| **SRS-NF-013** | Pengiriman Pesan Asinkron & Aman | Pengiriman OTP WhatsApp tidak boleh memblokir respons HTTP pengguna dan payload antrean harus terenkripsi. | `SendWhatsAppOtpJob` mengimplementasikan `ShouldQueue` dan `ShouldBeEncrypted`, dengan `timeout(10)` & `retry(2, 200)` serta logging status HTTP tanpa isi pesan. |
| **SRS-NF-014** | Standarisasi Nomor WhatsApp | Seluruh nomor WhatsApp yang masuk ke sistem harus diseragamkan formatnya sebelum disimpan atau digunakan untuk OTP. | Helper `Phone::normalize()` menstandarkan format `08...` / `+628...` menjadi `628...` pada registrasi, CRUD pengguna, dan permintaan OTP. |

---

## 4. Evaluasi & Perbaikan Use Case Diagram

### 4.1 Daftar Temuan Kesalahan pada Use Case Diagram Saat Ini

| No | Bagian Diagram | Temuan Masalah | Perbaikan yang Disarankan |
| --- | --- | --- | --- |
| 1 | Label Use Case | Typo **`Bayar Pendaftaraan`** (kelebihan huruf `a`). | Ubah menjadi **`Bayar Pendaftaran`**. |
| 2 | Label Use Case | Typo **`LIhat Dashboard Pengawasan`** (huruf `I` kapital). | Ubah menjadi **`Lihat Dashboard Pengawasan`**. |
| 3 | Label Use Case | Kapitalisasi tidak konsisten pada **`Link Grup Whatsapp`**. | Ubah menjadi **`Link Grup WhatsApp`**. |
| 4 | Relasi `Registrasi Akun` → `Login` | Menggunakan `«extend»` dari `Registrasi Akun` ke `Login`. Secara UML salah karena registrasi bukan cabang opsional dari proses login. | Jadikan **`Registrasi Akun`** sebagai use case mandiri yang terhubung langsung ke aktor **Calon Peserta** tanpa panah `«extend»` ke `Login`. |
| 5 | Relasi `Logout` → `Login` | Menggunakan `«extend»` dari `Logout` ke `Login`, dan tidak ada aktor yang terhubung langsung ke `Login` maupun `Logout`. | Jadikan **`Login`** dan **`Logout`** terhubung langsung ke aktor (atau generalisasi aktor **`Pengguna Terdaftar`**), bukan `Logout «extend» Login`. |
| 6 | Garis `«include»` ke `Login` | Terlalu banyak garis `«include»` silang-menyilang dari 12+ use case menuju `Login` sehingga diagram sulit dibaca. Selain itu, autentikasi sesi lebih tepat sebagai *precondition*, bukan selalu dieksekusi di dalam setiap use case. | Hapus garis `«include»` massal ke `Login`; gunakan **generalisasi aktor** (`Pengguna Terdaftar` → `Peserta`, `Admin`, `Bendahara`, `Ketua Pelaksana`, `Super Admin`) yang terhubung ke `Login`, `Logout`, `Ganti Password`, dan `Lupa Password`. |
| 7 | Aktor Eksternal | Hanya ada **Payment Gateway**; belum ada aktor **WhatsApp Gateway (Fonnte)**. | Tambahkan aktor sekunder **`WhatsApp Gateway (Fonnte)`** di sisi kanan, terhubung ke use case **`Kirim & Verifikasi OTP WhatsApp`**. |
| 8 | Use Case yang Hilang | Belum memuat: `Lupa Password`, `Ganti Password`, `Lihat Contact Person`, `Lihat Riwayat Pendaftaran`, `Unggah Ulang Berkas Ditolak`, `Ekspor Laporan Keuangan`, `Kelola Pengaturan Sistem`, `Lihat Log Aktivitas`, `Kelola Permohonan Reset Password`, serta `Terima Notifikasi Webhook Pembayaran`. | Tambahkan use case tersebut pada batas sistem (*system boundary*) sesuai pemetaan di Subbab 4.2. |
| 9 | Asosiasi Super Admin | Super Admin tidak terhubung ke `Lihat Dashboard Admin` dan `Lihat Dashboard Bendahara`, padahal di sistem Super Admin memiliki akses ke semua dashboard operasional. | Hubungkan Super Admin (atau nyatakan pewarisan hak akses operasional melalui garis asosiasi/generalisasi yang jelas) serta arahkan ke modul khusus Super Admin. |

---

### 4.2 Susunan Aktor & Use Case yang Direkomendasikan (Final & Sinkron SRS)

#### A. Daftar Aktor (8 Aktor)
1. **Calon Peserta** *(Aktor Utama — Tamu)*
2. **Pengguna Terdaftar** *(Aktor Abstrak / Generalisasi untuk: Peserta, Admin, Bendahara, Ketua Pelaksana, Super Admin)*
   - **Peserta**
   - **Admin**
   - **Bendahara**
   - **Ketua Pelaksana**
   - **Super Admin**
3. **Payment Gateway (Midtrans)** *(Aktor Sistem Eksternal)*
4. **WhatsApp Gateway (Fonnte)** *(Aktor Sistem Eksternal)*

#### B. Pemetaan Use Case & Relasi UML yang Tepat

| Kelompok / Modul | Use Case | Aktor Terhubung | Relasi UML yang Tepat | Ref. SRS |
| --- | --- | --- | --- | --- |
| **Portal Publik** | Lihat Halaman Home | Calon Peserta, Peserta | Asosiasi langsung | `SRS-F-001` |
| | Lihat Halaman Perlombaan | Calon Peserta, Peserta | Asosiasi langsung | `SRS-F-002` |
| | Lihat Detail Kategori Lomba | Calon Peserta, Peserta | Asosiasi langsung | `SRS-F-003` |
| | Lihat Halaman Contact Person | Calon Peserta, Peserta | Asosiasi langsung | `SRS-F-033` |
| **Autentikasi & Akun** | Registrasi Akun | Calon Peserta | Asosiasi langsung *(tanpa extend ke Login)* | `SRS-F-004`, `005` |
| | Login | Pengguna Terdaftar | Asosiasi langsung | `SRS-F-006` |
| | Logout | Pengguna Terdaftar | Asosiasi langsung | `SRS-F-007` |
| | Lupa Password | Pengguna Terdaftar | `«include»` → Kirim & Verifikasi OTP WhatsApp *(atau «extend» Ajukan Persetujuan Reset)* | `SRS-F-028` |
| | Ganti Password | Pengguna Terdaftar | `«include»` → Kirim & Verifikasi OTP WhatsApp *(saat gateway aktif)* | `SRS-F-029` |
| | Kirim & Verifikasi OTP WhatsApp | WhatsApp Gateway (Fonnte) | Di-include oleh `Lupa Password` & `Ganti Password` | `SRS-F-027` |
| **Pendaftaran & Pembayaran** | Daftar Perlombaan | Peserta | Asosiasi langsung | `SRS-F-008`, `009` |
| | Lihat Riwayat & Status Pendaftaran | Peserta | Asosiasi langsung *(mencakup status berkas, pembayaran, & link grup WA saat lunas)* | `SRS-F-012`, `030` |
| | Unggah Ulang Berkas Ditolak | Peserta | `«extend»` → Lihat Riwayat & Status Pendaftaran *(saat berkas ditolak)* | `SRS-F-030` |
| | Bayar Pendaftaran | Peserta | `«include»` → Proses Pembayaran | `SRS-F-010` |
| | Bayar Ulang | Peserta | `«extend»` → Bayar Pendaftaran *(saat status gagal/kedaluwarsa)* | `SRS-F-011` |
| | Proses Pembayaran | Payment Gateway (Midtrans) | Di-include oleh `Bayar Pendaftaran` | `SRS-F-013` |
| | Terima Notifikasi Webhook Pembayaran | Payment Gateway (Midtrans) | Asosiasi langsung dari Payment Gateway | `SRS-F-014` |
| | Unduh / Preview Berkas Privat | Peserta, Admin, Ketua, Super Admin | `«extend»` dari Verifikasi / Riwayat | `SRS-F-031` |
| **Operasional Admin** | Lihat Dashboard Admin | Admin, Super Admin | Asosiasi langsung | `SRS-F-015` |
| | Kelola Perlombaan & Kategori Lomba | Admin, Super Admin | Asosiasi langsung | `SRS-F-016` |
| | Verifikasi Pendaftaran & Berkas | Admin, Super Admin | Asosiasi langsung | `SRS-F-017` |
| **Keuangan Bendahara** | Lihat Dashboard Bendahara | Bendahara, Super Admin | Asosiasi langsung | `SRS-F-018` |
| | Pantau Pembayaran & Rekap Keuangan | Bendahara, Super Admin | Asosiasi langsung | `SRS-F-019`, `020` |
| | Ekspor Laporan Keuangan (CSV/Excel) | Bendahara, Super Admin | `«extend»` → Pantau Pembayaran & Rekap Keuangan | `SRS-F-020` |
| **Monitoring Ketua** | Lihat Rekap Peserta & Kategori *(Read-Only)* | Ketua Pelaksana, Super Admin | Asosiasi langsung | `SRS-F-021`, `022` |
| | Lihat Rekap Keuangan *(Read-Only)* | Ketua Pelaksana, Super Admin | Asosiasi langsung | `SRS-F-023` |
| **Pengawasan Super Admin** | Lihat Dashboard Pengawasan | Super Admin | Asosiasi langsung | `SRS-F-026` |
| | Kelola Pengguna & Hak Akses | Super Admin | Asosiasi langsung *(termasuk aktivasi/nonaktivasi akun)* | `SRS-F-024`, `025` |
| | Kelola Pengaturan Sistem Acara | Super Admin | Asosiasi langsung | `SRS-F-032` |
| | Kelola Permohonan Reset Password | Super Admin | Asosiasi langsung | `SRS-F-032` |
| | Lihat Log Aktivitas Sistem | Super Admin | Asosiasi langsung | `SRS-F-026` |

---

### 4.3 Panduan Tata Letak Rapi saat Menggambar Ulang Use Case Diagram

Agar diagram tidak penuh garis silang (*spaghetti lines*) di StarUML / Draw.io / Lucidchart:

1. **Kelompokkan Aktor Berdasarkan Posisi:**
   - **Sisi Kiri Atas:** `Calon Peserta`, `Pengguna Terdaftar` *(parent actor)*, `Peserta`.
   - **Sisi Kiri Bawah:** `Admin`, `Super Admin`, `Ketua Pelaksana`.
   - **Sisi Kanan:** `Payment Gateway (Midtrans)`, `WhatsApp Gateway (Fonnte)`, `Bendahara`.
2. **Gunakan Generalisasi Aktor (`──▷`):**
   - Tarik panah segitiga kosong (*generalization*) dari `Peserta`, `Admin`, `Bendahara`, `Ketua Pelaksana`, dan `Super Admin` ke `Pengguna Terdaftar`.
   - Hubungkan `Login`, `Logout`, `Ganti Password`, dan `Lupa Password` **hanya ke `Pengguna Terdaftar`**, sehingga menghemat puluhan garis panah.
3. **Gunakan `«include»` dan `«extend»` Secara Tepat & Hemat:**
   - `Bayar Pendaftaran` ──`«include»`──▶ `Proses Pembayaran` ─── `Payment Gateway`
   - `Bayar Ulang` ──`«extend»`──▶ `Bayar Pendaftaran`
   - `Unggah Ulang Berkas Ditolak` ──`«extend»`──▶ `Lihat Riwayat & Status Pendaftaran`
   - `Ekspor Laporan Keuangan` ──`«extend»`──▶ `Pantau Pembayaran & Rekap Keuangan`
   - `Lupa Password` & `Ganti Password` ──`«include»`──▶ `Kirim & Verifikasi OTP WhatsApp` ─── `WhatsApp Gateway (Fonnte)`

---

## 5. Checklist Tindak Lanjut Dokumentasi

- [ ] Perbarui tabel **SRS Fungsional** dari `SRS-F-001` s.d. `SRS-F-026` sesuai catatan penyempurnaan di Bagian 2.1.
- [ ] Tambahkan **`SRS-F-027` s.d. `SRS-F-033`** ke dalam dokumen SRS Fungsional.
- [ ] Tambahkan tabel **SRS Non-Fungsional (`SRS-NF-001` s.d. `SRS-NF-014`)** ke dalam dokumen SRS.
- [ ] Revisi **Use Case Diagram** (perbaiki 3 *typo*, perbaiki relasi `Login`/`Logout`/`Registrasi`, tambahkan aktor **WhatsApp Gateway (Fonnte)** dan use case baru).
- [ ] Putuskan cakupan **`SRS-F-025` (Kelola Data Peserta)**: apakah cukup diselaraskan ke *Kelola Pengguna + Verifikasi Pendaftar*, atau perlu dibuatkan fitur edit data pendaftaran peserta oleh Super Admin.
