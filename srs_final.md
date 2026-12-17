# Spesifikasi Kebutuhan Perangkat Lunak (SRS) & Use Case Diagram — HIMASI-Cup

Dokumen ini merupakan spesifikasi final **Sistem Informasi Pendaftaran HIMASI-Cup** yang telah diselaraskan sepenuhnya antara **Kebutuhan Fungsional (`SRS-F`)**, **Kebutuhan Non-Fungsional (`SRS-NF`)**, **Use Case Diagram**, dan **implementasi aktual aplikasi**.

---

## 1. Kebutuhan Fungsional (`SRS-F`)

Penomoran `SRS-F-001` s.d. `SRS-F-026` mempertahankan struktur dokumen awal dengan penyempurnaan redaksi agar sesuai sistem aktual, dilengkapi `SRS-F-027` s.d. `SRS-F-033` untuk fitur tambahan yang telah diterapkan maupun direncanakan.

| Nomor SRS | Deskripsi |
| --- | --- |
| **Calon Peserta & Peserta** | |
| SRS-F-001 | Sistem dapat menampilkan halaman *Home* dan halaman *Contact Person* sebagai pusat informasi penyelenggaraan, jadwal, serta kontak panitia HIMASI-Cup. |
| SRS-F-002 | Sistem dapat menampilkan halaman Perlombaan beserta katalog kategori lomba yang berstatus aktif. |
| SRS-F-003 | Sistem dapat menampilkan detail informasi, deskripsi, biaya, kuota, jadwal pendaftaran, serta ketentuan masing-masing kategori lomba tanpa menampilkan tautan grup WhatsApp secara publik. |
| **Calon Peserta** | |
| SRS-F-004 | Sistem dapat menampilkan halaman registrasi akun baru bagi calon peserta yang belum memiliki akun. |
| SRS-F-005 | Sistem dapat memvalidasi data akun baru (termasuk keunikan *username*, standarisasi nomor WhatsApp, dan kekuatan kata sandi), menyimpannya ke basis data, serta mengarahkan calon peserta ke halaman *login*. |
| **Seluruh Pengguna (Peserta, Admin, Bendahara, Ketua Pelaksana, Super Admin)** | |
| SRS-F-006 | Sistem dapat melakukan *Login* untuk mengautentikasi akun pengguna yang berstatus aktif dan mengarahkannya sesuai hak akses peran masing-masing. |
| SRS-F-007 | Sistem dapat melakukan *Logout* untuk mengakhiri sesi akses pengguna secara aman dari dalam sistem. |
| SRS-F-029 | Sistem dapat menyediakan fitur *Lupa Password* menggunakan verifikasi kode OTP WhatsApp, dilengkapi mekanisme cadangan berupa permohonan persetujuan Super Admin apabila layanan OTP tidak aktif. |
| SRS-F-030 | Sistem dapat menyediakan fitur *Ganti Password* bagi pengguna yang sedang masuk dengan memvalidasi kata sandi saat ini serta verifikasi OTP WhatsApp apabila layanan aktif. |
| **Peserta** | |
| SRS-F-008 | Sistem dapat menyediakan formulir pendaftaran perlombaan sesuai kategori yang dipilih peserta apabila lomba berstatus aktif, berada dalam jadwal pendaftaran, kuota masih tersedia, dan peserta belum terdaftar pada kategori tersebut. |
| SRS-F-009 | Sistem dapat menyimpan data pendaftaran (individu/tim) beserta berkas persyaratan privat (KTM dan karya desain bila diwajibkan), menerbitkan kode pendaftaran unik, serta membuat tagihan pembayaran. |
| SRS-F-010 | Sistem dapat mengarahkan peserta ke proses pembayaran pendaftaran melalui *Payment Gateway* (Midtrans). |
| SRS-F-011 | Sistem dapat menangani kondisi pembayaran gagal atau kedaluwarsa dengan menampilkan status transaksi serta menyediakan fitur **Bayar Ulang** yang menerbitkan transaksi baru tanpa menghapus riwayat transaksi sebelumnya. |
| SRS-F-012 | Sistem dapat memperbarui status pembayaran menjadi lunas dan menampilkan informasi lanjutan beserta tautan grup WhatsApp cabang lomba terkait ketika pembayaran telah berhasil. |
| SRS-F-027 | Sistem dapat menampilkan halaman riwayat pendaftaran peserta (mencakup status berkas dan status pembayaran) serta menyediakan fitur unggah ulang berkas beserta catatan penolakan apabila berkas ditolak panitia. |
| **Peserta, Admin, Ketua Pelaksana, & Super Admin** | |
| SRS-F-028 | Sistem dapat menyediakan akses pratinjau (*preview*) dan unduh berkas persyaratan privat (KTM dan karya desain) secara terotorisasi sesuai peran pengguna. |
| **Payment Gateway (Midtrans)** | |
| SRS-F-013 | Sistem dapat memproses transaksi pembayaran peserta dan menampilkan kanal pembayaran melalui *Payment Gateway*. |
| SRS-F-014 | Sistem dapat menerima, memverifikasi keabsahan, dan memproses notifikasi (*webhook*) maupun sinkronisasi status transaksi dari *Payment Gateway* secara otomatis. |
| **WhatsApp Gateway (Fonnte)** | |
| SRS-F-031 | Sistem dapat mengirimkan kode OTP 6 digit ke nomor WhatsApp pengguna melalui *WhatsApp Gateway* untuk kebutuhan pemulihan dan penggantian kata sandi. |
| SRS-F-033 | Sistem dapat mengirimkan notifikasi penolakan berkas beserta catatan penolakan ke nomor WhatsApp peserta melalui *WhatsApp Gateway* (Fonnte) apabila berkas pendaftaran ditolak oleh panitia. |
| **Admin & Super Admin** | |
| SRS-F-015 | Sistem dapat menampilkan *dashboard* Admin berisi ringkasan jumlah pendaftar, status verifikasi berkas, dan rekap pendaftar per kategori lomba. |
| SRS-F-016 | Sistem dapat menyediakan fitur pengelolaan data perlombaan dan kategori lomba (tambah, ubah, hapus, pengaturan deskripsi/biaya/kuota/jadwal/tautan grup WA, serta aktif/nonaktif kategori). |
| SRS-F-017 | Sistem dapat memfasilitasi pemantauan, pencarian, pemeriksaan berkas persyaratan, serta verifikasi pendaftaran peserta (setujui atau tolak dengan catatan penolakan wajib) beserta pencatatan verifikator. |
| **Bendahara & Super Admin** | |
| SRS-F-018 | Sistem dapat menampilkan *dashboard* Bendahara berisi ringkasan total pemasukan lunas serta jumlah transaksi menurut status (`menunggu`, `lunas`, `gagal`, dan `kedaluwarsa`). |
| SRS-F-019 | Sistem dapat memfasilitasi pemantauan dan pemfilteran transaksi pembayaran peserta berdasarkan kata kunci pencarian, kategori lomba, dan status (`menunggu`, `lunas`, `gagal`, atau `kedaluwarsa`). |
| SRS-F-020 | Sistem dapat menampilkan rekapitulasi pemasukan per cabang lomba serta menyediakan fitur ekspor laporan keuangan ke format CSV dan Excel (`.xls`) sesuai filter aktif. |
| **Ketua Pelaksana & Super Admin** | |
| SRS-F-021 | Sistem dapat menampilkan rekapan keseluruhan data peserta terdaftar secara *read-only* dilengkapi fitur pencarian dan filter kategori lomba. |
| SRS-F-022 | Sistem dapat menampilkan rekapan data per kategori perlombaan secara *read-only*, mencakup total pendaftar, berkas terverifikasi, peserta lunas, dan sisa kuota. |
| SRS-F-023 | Sistem dapat menampilkan ringkasan informasi total pemasukan keuangan secara *read-only* untuk kebutuhan monitoring penyelenggaraan. |
| **Super Admin** | |
| SRS-F-024 | Sistem dapat menyediakan fitur pengelolaan seluruh pengguna sistem (tambah, ubah, hapus, pengaturan peran/hak akses, serta aktivasi/nonaktivasi akun). |
| SRS-F-025 | Sistem dapat menyediakan akses menyeluruh bagi Super Admin untuk memantau akun peserta serta meninjau dan memverifikasi data pendaftaran peserta lintas modul operasional. |
| SRS-F-026 | Sistem dapat menampilkan *dashboard* pengawasan berisi ringkasan statistik sistem serta halaman riwayat **Log Aktivitas** (*audit trail*) yang dapat difilter dan dipaginasi. |
| SRS-F-032 | Sistem dapat menyediakan fitur pengelolaan pengaturan acara (tanggal acara, batas pendaftaran global, kontak panitia, tautan grup WA global) serta persetujuan/penolakan permohonan reset kata sandi. |

---

## 2. Kebutuhan Non-Fungsional (`SRS-NF`)

| Nomor SRS-NF | Kategori | Deskripsi |
| --- | --- | --- |
| **SRS-NF-001** | Keamanan & Hak Akses | Kata sandi pengguna harus tersimpan dalam bentuk terenkripsi (*hashed*) dan setiap fitur hanya dapat diakses oleh pengguna aktif sesuai peran masing-masing (*Role-Based Access Control*). |
| **SRS-NF-002** | Keamanan Input & *Webhook* | Sistem harus melindungi seluruh formulir dari serangan injeksi dan CSRF, serta memverifikasi keabsahan tanda tangan digital (*signature key*) pada setiap notifikasi *Payment Gateway*. |
| **SRS-NF-003** | Privasi Berkas & Tautan | Berkas persyaratan peserta harus disimpan pada penyimpanan privat yang tidak dapat diakses langsung melalui URL publik, dan tautan grup WhatsApp hanya boleh ditampilkan kepada peserta berstatus lunas. |
| **SRS-NF-004** | Integritas Data & Transaksi | Sistem harus mencegah pendaftaran ganda pada lomba yang sama, mencegah kelebihan kuota saat pendaftaran bersamaan, dan memastikan notifikasi pembayaran berulang tidak mengubah transaksi yang telah lunas. |
| **SRS-NF-005** | Validasi Berkas Unggahan | Sistem hanya menerima berkas unggahan berformat JPG, PNG, atau PDF dengan batas ukuran maksimal 2 MB untuk KTM dan 10 MB untuk karya desain. |
| **SRS-NF-006** | *Usability* & Responsivitas | Antarmuka sistem harus responsif dan mudah dioperasikan pada perangkat seluler maupun desktop, serta menyajikan halaman galat kustom (`403`, `404`, `500`) yang informatif. |
| **SRS-NF-007** | Performa & Jejak Audit | Daftar data berukuran besar harus disajikan dengan paginasi yang efisien, dan seluruh aktivitas kritikal pengguna serta panitia harus tercatat dalam log aktivitas (*audit trail*). |
| **SRS-NF-008** | Keamanan & Pembatasan OTP | Kode OTP harus tersimpan dalam bentuk ter-hash dengan masa berlaku 5 menit, bersifat sekali pakai, dikirim secara asinkron tanpa tercatat di log, serta dibatasi frekuensi permintaan dan percobaannya untuk mencegah *brute-force*. |

---

## 3. Spesifikasi Use Case Diagram (Revisi Final)

### 3.1 Daftar Aktor

| Jenis Aktor | Nama Aktor | Peran dalam Sistem |
| --- | --- | --- |
| **Aktor Utama (Tamu)** | Calon Peserta | Melihat informasi publik HIMASI-Cup dan melakukan registrasi akun baru. |
| **Aktor Generalisasi** | Pengguna Terdaftar | Aktor induk abstrak untuk seluruh pengguna yang dapat *Login*, *Logout*, *Lupa Password*, dan *Ganti Password*. |
| **Aktor Utama (Internal)** | Peserta | Mendaftar lomba, membayar/bayar ulang, memantau riwayat & status, mengunggah ulang berkas ditolak, serta mengakses link grup WA saat lunas. |
| | Admin | Melihat dashboard Admin, mengelola cabang lomba, dan memverifikasi pendaftaran & berkas peserta. |
| | Bendahara | Melihat dashboard Bendahara, memantau transaksi pembayaran, melihat rekap cabang, dan mengekspor laporan keuangan. |
| | Ketua Pelaksana | Memantau rekap peserta, rekap kategori & kuota, serta ringkasan keuangan secara *read-only*. |
| | Super Admin | Mengawasi seluruh sistem, mengelola pengguna & hak akses, mengatur acara, memproses permohonan reset password, melihat log aktivitas, serta memiliki akses lintas operasional. |
| **Aktor Eksternal** | *Payment Gateway* (Midtrans) | Memproses transaksi pembayaran peserta dan mengirimkan notifikasi status transaksi (*webhook*). |
| | *WhatsApp Gateway* (Fonnte) | Mengirimkan kode OTP 6 digit serta notifikasi penolakan berkas ke nomor WhatsApp pengguna. |

---

### 3.2 Pemetaan Use Case, Relasi UML, dan Keterkaitan SRS

| Modul | Nama Use Case | Aktor Terkait | Relasi UML | Referensi SRS |
| --- | --- | --- | --- | --- |
| **Portal Publik** | Lihat Halaman Home & Contact Person | Calon Peserta, Peserta | Asosiasi langsung | `SRS-F-001` |
| | Lihat Halaman Perlombaan | Calon Peserta, Peserta | Asosiasi langsung | `SRS-F-002` |
| | Lihat Detail Kategori Lomba | Calon Peserta, Peserta | Asosiasi langsung | `SRS-F-003` |
| **Autentikasi & Akun** | Registrasi Akun | Calon Peserta | Asosiasi langsung *(mandiri, bukan extend Login)* | `SRS-F-004`, `005` |
| | Login | Pengguna Terdaftar | Asosiasi langsung | `SRS-F-006` |
| | Logout | Pengguna Terdaftar | Asosiasi langsung | `SRS-F-007` |
| | Lupa Password | Pengguna Terdaftar | `«include»` → Kirim & Verifikasi OTP WhatsApp | `SRS-F-029` |
| | Ganti Password | Pengguna Terdaftar | `«include»` → Kirim & Verifikasi OTP WhatsApp | `SRS-F-030` |
| | Kirim & Verifikasi OTP WhatsApp | *WhatsApp Gateway* (Fonnte) | Di-include oleh `Lupa Password` & `Ganti Password` | `SRS-F-031` |
| **Pendaftaran & Pembayaran** | Daftar Perlombaan | Peserta | Asosiasi langsung | `SRS-F-008`, `009` |
| | Bayar Pendaftaran | Peserta | `«include»` → Proses Pembayaran | `SRS-F-010` |
| | Bayar Ulang | Peserta | `«extend»` → Bayar Pendaftaran *(saat gagal/kedaluwarsa)* | `SRS-F-011` |
| | Proses Pembayaran | *Payment Gateway* (Midtrans) | Di-include oleh `Bayar Pendaftaran` | `SRS-F-013` |
| | Terima Notifikasi Webhook Pembayaran | *Payment Gateway* (Midtrans) | Asosiasi langsung dari *Payment Gateway* | `SRS-F-014` |
| | Lihat Riwayat, Status Pembayaran, & Link Grup WhatsApp | Peserta | Asosiasi langsung | `SRS-F-012`, `027` |
| | Unggah Ulang Berkas Ditolak | Peserta | `«extend»` → Lihat Riwayat, Status Pembayaran, & Link Grup WhatsApp | `SRS-F-027` |
| | Pratinjau & Unduh Berkas Privat | Peserta, Admin, Ketua, Super Admin | `«extend»` dari Riwayat / Verifikasi Pendaftaran | `SRS-F-028` |
| **Operasional Admin** | Lihat Dashboard Admin | Admin, Super Admin | Asosiasi langsung | `SRS-F-015` |
| | Kelola Perlombaan & Kategori Lomba | Admin, Super Admin | Asosiasi langsung | `SRS-F-016` |
| | Verifikasi Pendaftaran & Berkas | Admin, Super Admin | Asosiasi langsung | `SRS-F-017` |
| | Kirim Notifikasi Penolakan Berkas via WhatsApp | *WhatsApp Gateway* (Fonnte) | `«extend»` → Verifikasi Pendaftaran & Berkas *(saat berkas ditolak)* | `SRS-F-033` |
| **Keuangan Bendahara** | Lihat Dashboard Bendahara | Bendahara, Super Admin | Asosiasi langsung | `SRS-F-018` |
| | Pantau Pembayaran & Rekap Keuangan | Bendahara, Super Admin | Asosiasi langsung | `SRS-F-019`, `020` |
| | Ekspor Laporan Keuangan (CSV/Excel) | Bendahara, Super Admin | `«extend»` → Pantau Pembayaran & Rekap Keuangan | `SRS-F-020` |
| **Monitoring Ketua** | Lihat Rekap Peserta & Kategori *(Read-Only)* | Ketua Pelaksana, Super Admin | Asosiasi langsung | `SRS-F-021`, `022` |
| | Lihat Rekap Keuangan *(Read-Only)* | Ketua Pelaksana, Super Admin | Asosiasi langsung | `SRS-F-023` |
| **Pengawasan Super Admin** | Lihat Dashboard Pengawasan & Log Aktivitas | Super Admin | Asosiasi langsung | `SRS-F-026` |
| | Kelola Pengguna & Hak Akses | Super Admin | Asosiasi langsung | `SRS-F-024`, `025` |
| | Kelola Pengaturan Acara & Permohonan Reset Password | Super Admin | Asosiasi langsung | `SRS-F-032` |

---

### 3.3 Kode PlantUML Use Case Diagram (Siap Render / Acuan StarUML & Draw.io)

Anda dapat menempelkan kode berikut ke [PlantUML Online](https://www.plantuml.com/plantuml/) untuk langsung menghasilkan gambar Use Case Diagram yang rapi, atau menjadikannya acuan tata letak saat menggambar ulang di StarUML/Draw.io:

```plantuml
@startuml
left to right direction
skinparam packageStyle rectangle
skinparam shadowing false

actor "Calon Peserta" as Guest
actor "Pengguna Terdaftar" as AuthUser
actor "Peserta" as Peserta
actor "Admin" as Admin
actor "Bendahara" as Bendahara
actor "Ketua Pelaksana" as Ketua
actor "Super Admin" as SuperAdmin
actor "Payment Gateway\n(Midtrans)" as Midtrans
actor "WhatsApp Gateway\n(Fonnte)" as Fonnte

' Generalisasi Aktor (menghindari garis include Login yang silang-menyilang)
Peserta -|> AuthUser
Admin -|> AuthUser
Bendahara -|> AuthUser
Ketua -|> AuthUser
SuperAdmin -|> AuthUser

rectangle "Sistem Informasi Pendaftaran HIMASI-Cup" {
  ' Portal Publik
  usecase "Lihat Halaman Home &\nContact Person" as UC_Home
  usecase "Lihat Halaman Perlombaan" as UC_Lomba
  usecase "Lihat Detail Kategori Lomba" as UC_Detail

  ' Autentikasi & Akun
  usecase "Registrasi Akun" as UC_Reg
  usecase "Login" as UC_Login
  usecase "Logout" as UC_Logout
  usecase "Lupa Password" as UC_Forgot
  usecase "Ganti Password" as UC_ChangePwd
  usecase "Kirim & Verifikasi\nOTP WhatsApp" as UC_Otp

  ' Pendaftaran & Pembayaran Peserta
  usecase "Daftar Perlombaan" as UC_Daftar
  usecase "Bayar Pendaftaran" as UC_Bayar
  usecase "Bayar Ulang" as UC_BayarUlang
  usecase "Proses Pembayaran" as UC_ProsesBayar
  usecase "Terima Notifikasi\nWebhook Pembayaran" as UC_Webhook
  usecase "Lihat Riwayat, Status Pembayaran,\n& Link Grup WhatsApp" as UC_Riwayat
  usecase "Unggah Ulang\nBerkas Ditolak" as UC_Reupload
  usecase "Pratinjau & Unduh\nBerkas Privat" as UC_File

  ' Operasional Admin
  usecase "Lihat Dashboard Admin" as UC_DashAdmin
  usecase "Kelola Perlombaan &\nKategori Lomba" as UC_KelolaLomba
  usecase "Verifikasi Pendaftaran\n& Berkas" as UC_Verif
  usecase "Kirim Notifikasi Penolakan\nBerkas via WhatsApp" as UC_NotifTolak

  ' Keuangan Bendahara
  usecase "Lihat Dashboard Bendahara" as UC_DashBendahara
  usecase "Pantau Pembayaran &\nRekap Keuangan" as UC_PantauBayar
  usecase "Ekspor Laporan Keuangan\n(CSV / Excel)" as UC_Export

  ' Monitoring Ketua
  usecase "Lihat Rekap Peserta &\nKategori (Read-Only)" as UC_RekapPeserta
  usecase "Lihat Rekap Keuangan\n(Read-Only)" as UC_RekapKeu

  ' Pengawasan Super Admin
  usecase "Lihat Dashboard Pengawasan\n& Log Aktivitas" as UC_DashSA
  usecase "Kelola Pengguna &\nHak Akses" as UC_KelolaUser
  usecase "Kelola Pengaturan Acara &\nPersetujuan Reset Password" as UC_Settings
}

' Asosiasi Portal Publik & Registrasi
Guest -- UC_Home
Guest -- UC_Lomba
Guest -- UC_Detail
Guest -- UC_Reg

' Asosiasi Umum Pengguna Terdaftar
AuthUser -- UC_Login
AuthUser -- UC_Logout
AuthUser -- UC_Forgot
AuthUser -- UC_ChangePwd

' Asosiasi Peserta
Peserta -- UC_Home
Peserta -- UC_Lomba
Peserta -- UC_Detail
Peserta -- UC_Daftar
Peserta -- UC_Bayar
Peserta -- UC_Riwayat

' Asosiasi Admin
Admin -- UC_DashAdmin
Admin -- UC_KelolaLomba
Admin -- UC_Verif

' Asosiasi Bendahara
Bendahara -- UC_DashBendahara
Bendahara -- UC_PantauBayar

' Asosiasi Ketua Pelaksana
Ketua -- UC_RekapPeserta
Ketua -- UC_RekapKeu

' Asosiasi Super Admin
SuperAdmin -- UC_DashSA
SuperAdmin -- UC_KelolaUser
SuperAdmin -- UC_Settings
SuperAdmin -- UC_DashAdmin
SuperAdmin -- UC_KelolaLomba
SuperAdmin -- UC_Verif
SuperAdmin -- UC_DashBendahara
SuperAdmin -- UC_PantauBayar
SuperAdmin -- UC_RekapPeserta
SuperAdmin -- UC_RekapKeu

' Asosiasi Aktor Eksternal
UC_ProsesBayar -- Midtrans
UC_Webhook -- Midtrans
UC_Otp -- Fonnte
UC_NotifTolak -- Fonnte

' Relasi Include & Extend
UC_Forgot ..> UC_Otp : <<include>>
UC_ChangePwd ..> UC_Otp : <<include>>
UC_Bayar ..> UC_ProsesBayar : <<include>>
UC_BayarUlang ..> UC_Bayar : <<extend>>
UC_Reupload ..> UC_Riwayat : <<extend>>
UC_File ..> UC_Riwayat : <<extend>>
UC_File ..> UC_Verif : <<extend>>
UC_NotifTolak ..> UC_Verif : <<extend>>
UC_Export ..> UC_PantauBayar : <<extend>>
@enduml
```

---

## 4. Ringkasan Perbaikan yang Dilakukan dari Versi Sebelumnya

1. **Penyelarasan Redaksi SRS Fungsional:** Memperbarui `SRS-F-001` s.d. `SRS-F-026` (termasuk status `kedaluwarsa`, fitur ekspor CSV/Excel, *read-only* Ketua, dan aktivasi akun) serta menambahkan `SRS-F-027` s.d. `SRS-F-033` (termasuk notifikasi penolakan berkas melalui WhatsApp/Fonnte) agar seluruh fitur sistem tercakup.
2. **Kelengkapan SRS Non-Fungsional:** Menambahkan 8 poin `SRS-NF-001` s.d. `SRS-NF-008` yang ringkas, terukur, dan bebas dari jargon implementasi kode yang berlebihan.
3. **Koreksi Standar UML pada Use Case Diagram:** Menghapus 3 *typo* (`Bayar Pendaftaraan`, `LIhat Dashboard Pengawasan`, `Link Grup Whatsapp`), membetulkan relasi `Registrasi Akun` dan `Logout` agar tidak menjadi `«extend»` dari `Login`, menyederhanakan panah dengan generalisasi `Pengguna Terdaftar`, serta menambahkan aktor **WhatsApp Gateway (Fonnte)**.
