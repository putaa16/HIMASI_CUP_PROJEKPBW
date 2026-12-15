# Panduan Pendaftaran & Pengelolaan Payment Gateway (Midtrans) HIMASI-Cup

Dokumen ini menjawab apakah perlu mendaftarkan akun Payment Gateway (**PG**), bagaimana langkah registrasinya, serta bagaimana tata kelola teknis dan operasional agar pembayaran **HIMASI-Cup** (berbasis **Midtrans Snap**) berjalan aman, otomatis, dan mudah diaudit.

---

## 1. Apakah Perlu Mendaftarkan Akun Payment Gateway?

**Ya, wajib.** Aplikasi HIMASI-Cup tidak bisa membuat halaman pembayaran (*Snap Checkout*), menerima transaksi QRIS/Virtual Account/E-Wallet, ataupun menerima *webhook* otomatis tanpa **Server Key** dan **Client Key** yang diterbitkan dari akun Midtrans (*Midtrans Administration Portal / MAP*).

Namun, kebutuhan pendaftarannya dibedakan menjadi **2 mode (environment)** dalam satu akun MAP:

| Mode | Kapan Digunakan | Syarat & Biaya | Cara Uji Transaksi |
| --- | --- | --- | --- |
| **Sandbox** *(Pengembangan & Tugas Kuliah)* | Development lokal (Laragon), demo proyek PBW, pengujian alur daftar & webhook. | **Gratis & langsung aktif** begitu daftar akun dengan email + nomor HP valid. Tidak butuh dokumen legal/rekening pencairan. | Tidak memakai uang asli; simulasi bayar lewat **Midtrans Sandbox Simulator** (`simulator.sandbox.midtrans.com`). |
| **Production** *(Acara Nyata HIMASI-Cup)* | Saat pendaftaran resmi dibuka dan menerima uang sungguhan dari peserta. | Memerlukan **aktivasi & verifikasi (KYC)** identitas penanggung jawab (perorangan/organisasi) + rekening bank pencairan. Berlaku biaya transaksi (*MDR*) per metode bayar. | Menggunakan uang asli dari peserta; dana masuk ke saldo Midtrans lalu dicairkan (*payout/settlement*) ke rekening panitia. |

> **Catatan:** Data transaksi, pengaturan webhook, dan API Key antara **Sandbox** dan **Production** terpisah sepenuhnya. Pastikan memilih environment yang benar melalui menu dropdown di pojok kiri atas Dashboard Midtrans.

---

## 2. Langkah Mendaftarkan & Menghubungkan Akun Midtrans

### A. Registrasi Akun
1. Daftar di [dashboard.midtrans.com/register](https://dashboard.midtrans.com/register) menggunakan **email resmi panitia/HIMASI** (hindari email pribadi agar mudah diserahterimakan ke kepengurusan berikutnya) dan nomor HP aktif.
2. Lengkapi informasi dasar di **Settings > General Settings** (nama merchant tanpa simbol, misal `HIMASI CUP`).
3. Untuk tahap pengembangan/pengujian, langsung beralih ke mode **Sandbox** (pojok kiri atas dashboard).
4. Jika akan dipakai untuk acara nyata, ajukan aktivasi **Production** minimal 1–2 minggu sebelum pendaftaran dibuka agar proses verifikasi dokumen & rekening bank selesai tepat waktu.

### B. Mengambil API Keys & Mengisi `.env`
1. Buka **Settings > Access Keys** pada Dashboard Midtrans (pastikan sesuai environment Sandbox/Production).
2. Salin **Client Key** dan **Server Key**, lalu tambahkan ke file `.env` proyek HIMASI-Cup (saat ini variabel Midtrans belum tertulis di `.env`, meski sudah dibaca oleh `config/himasi.php`):

```env
# Mode Sandbox (Pengembangan / Testing)
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxxxxxxxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxxxxxxxxxxxxxx
MIDTRANS_SNAP_URL=https://app.sandbox.midtrans.com/snap/v1/transactions

# Mode Production (Ganti saat go-live acara nyata)
# MIDTRANS_SERVER_KEY=Mid-server-xxxxxxxxxxxxxxxxxxxx
# MIDTRANS_CLIENT_KEY=Mid-client-xxxxxxxxxxxxxxxxxxxx
# MIDTRANS_SNAP_URL=https://app.midtrans.com/snap/v1/transactions
```

3. Jalankan `php artisan config:clear` setiap kali mengubah nilai `.env`.

### C. Mengatur Webhook (*Payment Notification URL*)
Agar status pembayaran di database HIMASI-Cup otomatis berubah menjadi `lunas`, `gagal`, atau `kedaluwarsa` tanpa cek manual:
1. Buka **Settings > Configuration** di Dashboard Midtrans.
2. Isi **Payment Notification URL** dengan alamat endpoint webhook aplikasi:
   - **Production (Hosting/VPS dengan HTTPS):** `https://domain-himasicup.ac.id/midtrans/webhook`
   - **Development Lokal (Laragon):** Midtrans tidak bisa mengirim webhook ke `http://localhost`. Gunakan *tunneling* HTTPS sementara seperti **ngrok** atau **Cloudflare Tunnel (`cloudflared`)**, lalu masukkan URL publiknya (misal `https://xxxx.ngrok-free.app/midtrans/webhook`).
3. Atur juga **Finish / Unfinish / Error Redirect URL** ke halaman riwayat atau tagihan peserta agar peserta diarahkan kembali ke website HIMASI-Cup setelah selesai membayar.
4. Di menu **Settings > Snap Preferences**, pilih hanya metode pembayaran yang diinginkan panitia (misalnya **QRIS**, **GoPay/ShopeePay**, dan **Virtual Account Bank**) serta atur batas waktu kadaluwarsa (*expiry*) agar konsisten dengan batas 24 jam di aplikasi.

---

## 3. Cara Mengelola Payment Gateway dengan Baik

Pengelolaan PG yang baik mencakup **3 aspek**: Tata Kelola Akun, Keandalan Teknis di Aplikasi, dan Rekonsiliasi Keuangan.

### A. Tata Kelola Akun & Keamanan Akses (Sisi Panitia)
1. **Kepemilikan Organisasi, Bukan Pribadi:** Gunakan email resmi HIMASI untuk pemilik akun (*Owner*) dan aktifkan **2FA (Two-Factor Authentication)**.
2. **Pemisahan Hak Akses di Dashboard Midtrans:** Jangan berbagi satu akun login ke semua panitia. Manfaatkan pengaturan pengguna (*User Management*) di Dashboard Midtrans:
   - **Tim Teknis / Super Admin:** akses pengaturan API Keys & Webhook.
   - **Bendahara:** akses monitoring transaksi, laporan mutasi, dan pencairan dana (*payout*).
   - **Ketua Pelaksana:** akses lihat (*read-only*) bila diperlukan.
3. **Kerahasiaan `Server Key`:**
   - `Client Key` aman dipakai di frontend, sedangkan **`Server Key` bersifat sangat rahasia**—hanya boleh berada di `.env` server dan **tidak boleh** di-commit ke Git atau dibagikan di grup chat.
   - Jika `Server Key` bocor atau kepanitiaan berganti, segera lakukan rotasi key di Dashboard Midtrans.
4. **Perencanaan Biaya Transaksi (*MDR*):** Setiap metode pembayaran di mode Production memiliki potongan biaya layanan Midtrans (misalnya QRIS persentase tertentu, Virtual Account biaya flat per transaksi). Panitia harus memutuskan sejak awal apakah biaya ini ditanggung kas panitia atau sudah diperhitungkan dalam nominal biaya pendaftaran lomba.

---

### B. Praktik Terbaik Teknis (Sisi Aplikasi Laravel)
Mengacu pada dokumentasi resmi Midtrans dan rancangan optimasi di [`perancangan_half.md`](perancangan_half.md):

1. **Wajib HTTPS & Port Standar (80/443):** Endpoint webhook di Production harus menggunakan sertifikat SSL valid (bukan *self-signed*) dan tidak melakukan redirect `301`/`302`.
2. **Verifikasi `signature_key` SHA-512:** Setiap request masuk ke `/midtrans/webhook` wajib dicocokkan ulang dengan rumus:
   ```text
   SHA512(order_id + status_code + gross_amount + ServerKey)
   ```
   Gunakan `hash_equals()` dan pakai string `gross_amount` persis dari payload Midtrans (misal `"150000.00"`). Tolak dengan HTTP `403` jika tidak cocok.
3. **Idempoten & Tahan *Race Condition*:**
   - Midtrans dapat mengirim ulang notifikasi hingga **5 kali** (interval 2m, 10m, 30m, 90m, 210m) jika server gagal merespons `2xx`, atau notifikasi bisa datang tidak berurutan.
   - Kunci baris transaksi dengan `lockForUpdate()` di dalam `DB::transaction()`. Jika status sudah `lunas`, langsung kembalikan HTTP `200` tanpa menimpa data.
   - Jaga respons webhook tetap cepat (**idealnya < 5 detik**, karena batas timeout Midtrans adalah 15 detik).
4. **Cek 3 Field Utama untuk Konfirmasi Lunas:**
   - `status_code == "200"`
   - `transaction_status` bernilai `settlement`, atau `capture` dengan `fraud_status === "accept"`
   - Pisahkan status `expire` (`kedaluwarsa`) dari `deny`/`cancel` (`gagal`).
5. **Alur Bayar Ulang dengan `order_id` Baru:** Midtrans menolak transaksi baru jika `order_id` pernah dipakai. Setiap klik **Bayar Ulang** harus membuat baris `payments` baru dengan `order_id` unik baru, sementara baris lama tetap disimpan sebagai riwayat gagal/kedaluwarsa.
6. **Fallback *GET Status API*:** Jika webhook terlambat (SLA normal *settlement* ~20 detik, *expiry* ~90 detik) atau terlewat karena server sempat down, sediakan tombol **"Cek Status Pembayaran"** bagi peserta/bendahara yang memanggil API Midtrans `GET /v2/{order_id}/status` untuk sinkronisasi manual secara aman.
7. **Simpan Bukti Audit (`gateway_payload` & `activity_logs`):** Simpan JSON notifikasi Midtrans di kolom `gateway_payload` dan catat setiap perubahan status ke `activity_logs` untuk memudahkan penelusuran jika peserta mengklaim sudah membayar.

---

### C. Pengelolaan Keuangan & Rekonsiliasi (Sisi Bendahara)
1. **Rekonsiliasi Rutin (Harian / Mingguan):** Bandingkan total transaksi berstatus `lunas` di **Dashboard Bendahara HIMASI-Cup** dengan laporan **Transactions / Settlement** di Dashboard Midtrans berdasarkan `order_id` dan `transaction_id`.
2. **Jadwal Pencairan (*Payout*):** Catat bahwa dana dari peserta tidak langsung masuk ke rekening bank detik itu juga, melainkan melewati siklus *settlement* Midtrans (umumnya H+1 s.d. H+2 hari kerja tergantung metode bayar). Pastikan Bendahara menyesuaikan arus kas kebutuhan acara.
3. **SOP Penanganan Kendala Peserta:**
   - *Peserta sudah transfer tapi status masih "Menunggu":* Cek `order_id` di Dashboard Midtrans atau jalankan sinkronisasi *GET Status API*.
   - *Tagihan kedaluwarsa sebelum sempat bayar:* Arahkan peserta klik **Bayar Ulang** (bukan mendaftar ulang akun baru).
   - *Salah transfer / pembatalan:* Lakukan proses *refund* melalui prosedur resmi Bendahara & Dashboard Midtrans agar tercatat di pembukuan.

---

## 4. Checklist Kesiapan Go-Live Payment Gateway

- [ ] Akun Midtrans terdaftar dengan email resmi panitia + 2FA aktif.
- [ ] Seluruh alur (Bayar sukses, Bayar gagal/kedaluwarsa, **Bayar Ulang**, dan buka link grup WA setelah `lunas`) sudah lolos uji di mode **Sandbox** menggunakan Sandbox Simulator.
- [ ] Aktivasi mode **Production** & verifikasi rekening pencairan telah disetujui Midtrans.
- [ ] `.env` di server Production sudah diganti ke `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan `MIDTRANS_SNAP_URL` versi Production (`https://app.midtrans.com/snap/v1/transactions`).
- [ ] **Payment Notification URL** di Dashboard Production sudah diarahkan ke domain HTTPS asli (`/midtrans/webhook`).
- [ ] Lakukan 1 kali **uji transaksi asli bernilai kecil** di Production untuk memastikan webhook masuk, status berubah `lunas`, dan dana tercatat di Dashboard Midtrans sebelum pendaftaran dibuka untuk umum.
