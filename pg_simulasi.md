# Panduan Simulasi Payment Gateway Midtrans — HIMASI-Cup

Dokumen ini menjelaskan **2 cara simulasi pembayaran Midtrans** pada proyek **HIMASI-Cup** (Laravel 12 di Laragon):
1. **Simulasi Resmi via Midtrans Sandbox & Payment Simulator** *(paling realistis, menggunakan halaman Snap asli tanpa uang sungguhan)*.
2. **Simulasi Webhook Lokal via PowerShell** *(cepat, bisa offline/tanpa ngrok, cocok untuk pengujian teknis & demo cepat di localhost)*.

---

## Metode 1: Simulasi Resmi dengan Midtrans Sandbox (Direkomendasikan)

Metode ini menguji alur *end-to-end* secara nyata: peserta klik **Bayar Sekarang** → diarahkan ke halaman **Midtrans Snap** → dibayar lewat **Midtrans Payment Simulator** → Midtrans mengirim **Webhook** ke Laravel → status otomatis berubah menjadi **`lunas`** dan tautan **Grup WhatsApp** terbuka.

### Langkah 1 — Siapkan Kunci Sandbox di `.env`
1. Login ke [dashboard.midtrans.com](https://dashboard.midtrans.com) dan pastikan dropdown kiri atas berada pada mode **Sandbox**.
2. Buka **Settings > Access Keys**, salin **Server Key** dan **Client Key**.
3. Tambahkan ke file `.env` di proyek HIMASI-Cup:
   ```env
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxxxxxxxxxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxxxxxxxxxxxxxx
   MIDTRANS_SNAP_URL=https://app.sandbox.midtrans.com/snap/v1/transactions
   ```
4. Bersihkan cache konfigurasi:
   ```powershell
   php artisan config:clear
   ```

### Langkah 2 — Ekspos Localhost dengan Tunnel HTTPS (Agar Webhook Masuk)
Midtrans tidak dapat mengirim *HTTP Notification (Webhook)* ke `http://localhost`. Jalankan server lokal lalu buka tunnel HTTPS sementara:

1. Jalankan Laravel di terminal 1:
   ```powershell
   php artisan serve
   ```
2. Jalankan tunnel di terminal 2 (pilih salah satu):
   - **Menggunakan ngrok:**
     ```powershell
     ngrok http 8000
     ```
   - **Atau Cloudflare Tunnel (tanpa akun):**
     ```powershell
     cloudflared tunnel --url http://127.0.0.1:8000
     ```
3. Salin URL HTTPS yang dihasilkan (contoh: `https://abcd-1234.ngrok-free.app`).
4. Di Dashboard Midtrans (**Sandbox**), buka **Settings > Configuration**, lalu isi **Payment Notification URL**:
   ```text
   https://abcd-1234.ngrok-free.app/midtrans/webhook
   ```
   *(Catatan: endpoint `/midtrans/webhook` sudah dikecualikan dari CSRF di `bootstrap/app.php`.)*

### Langkah 3 — Jalankan Transaksi & Simulasi Pembayaran
1. Login ke aplikasi HIMASI-Cup sebagai peserta (contoh dari seeder: `siti_aisyah` / `Peserta123` atau daftar lomba baru).
2. Buka halaman **Riwayat → Detail & Tagihan**, lalu klik **Bayar Sekarang**.
3. Anda akan diarahkan ke halaman **Midtrans Snap Checkout**. Pilih metode pembayaran, lalu selesaikan di **Midtrans Sandbox Simulator** sesuai metode yang dipilih:

| Metode Pembayaran di Snap | Cara Simulasi Pembayaran | Tautan Simulator Resmi Midtrans |
| --- | --- | --- |
| **QRIS / GoPay (Desktop)** | Klik kanan gambar QR Code di Snap → *Copy image address* (URL gambar QR) → tempel di simulator → klik **Scan QR** → **Pay**. | `https://simulator.sandbox.midtrans.com/v2/qris/index` |
| **BCA Virtual Account** | Salin nomor VA BCA yang tampil di Snap → tempel di simulator → klik **Inquire** → **Pay**. | `https://simulator.sandbox.midtrans.com/bca/va/index` |
| **BNI Virtual Account** | Salin nomor VA BNI → tempel di simulator → klik **Inquire** → **Pay**. | `https://simulator.sandbox.midtrans.com/bni/va/index` |
| **BRI / Permata / Mandiri / BSI / CIMB / Danamon VA** | Pilih nama bank pada halaman simulator → masukkan nomor VA (khusus Mandiri: masukkan *Company Code* & *Bill Key*) → klik **Inquire** → **Pay**. | `https://simulator.sandbox.midtrans.com/openapi/va/index` |

4. Setelah klik **Pay** di simulator:
   - Midtrans akan mengirim HTTP POST ke `/midtrans/webhook` dalam ±5–20 detik.
   - Halaman tagihan HIMASI-Cup otomatis melakukan *polling* `/tagihan/{id}/status` setiap 5 detik dan me-reload halaman menjadi **Pembayaran lunas** beserta tombol **Bergabung ke Grup WhatsApp**.
   - Di **Dashboard Bendahara** (`bendahara_himasi` / `Bendahara123`), nominal pemasukan dan status transaksi otomatis bertambah menjadi `Lunas`.

### Langkah 4 — Simulasi Skenario Gagal & Kedaluwarsa di Sandbox
Untuk menguji skenario selain `lunas`:
- **Simulasi Batal (`cancel`):** Buat transaksi hingga muncul nomor VA/QR di Snap, lalu buka **Dashboard Midtrans (Sandbox) > Transactions**, klik transaksi berstatus *Pending*, kemudian klik tombol **Cancel**. Midtrans akan mengirim webhook `cancel` → status di aplikasi berubah menjadi `gagal`.
- **Simulasi Kedaluwarsa (`expire`):** Di Dashboard Midtrans (**Settings > Snap Preferences**) atau payload transaksi, atur masa berlaku pendek (misalnya 1 menit) saat pengujian, biarkan tagihan tidak dibayar hingga lewat waktu → Midtrans mengirim webhook `expire`.

---

## Metode 2: Simulasi Webhook Lokal via PowerShell (Tanpa Tunnel / Offline)

Jika sedang menguji secara lokal di `http://127.0.0.1:8000` tanpa internet atau ingin menguji validasi keamanan webhook secara cepat, Anda bisa mengirim simulasi notifikasi Midtrans langsung ke `POST /midtrans/webhook` dengan `signature_key` SHA-512 yang valid.

### Prasyarat
1. Pastikan `MIDTRANS_SERVER_KEY` terisi di `.env` (boleh menggunakan key Sandbox asli atau key uji lokal seperti `SB-Mid-server-local-test-key`, lalu jalankan `php artisan config:clear`).
2. Jalankan `php artisan serve`.
3. Cek `order_id` dan `amount` transaksi berstatus `menunggu` di database (dari hasil seeder sudah tersedia beberapa transaksi `menunggu`):
   ```powershell
   php artisan tinker --execute="App\Models\Payment::where('status','menunggu')->get(['id','order_id','amount','status'])->each(fn(`$p) => print(`$p->order_id.' | Rp'.`$p->amount.PHP_EOL));"
   ```

### Skrip PowerShell Simulasi Webhook Midtrans
Ganti `$orderId`, `$amount`, `$serverKey`, dan `$txStatus` sesuai skenario uji (`settlement` untuk **lunas**, `expire` untuk **kedaluwarsa**, `cancel` atau `deny` untuk **gagal**):

```powershell
# Konfigurasi simulasi
$baseUrl    = "http://127.0.0.1:8000"
$serverKey  = "SB-Mid-server-local-test-key"   # Harus sama dengan MIDTRANS_SERVER_KEY di .env
$orderId    = "HC-20261214000000-00007"        # Order ID yang masih berstatus 'menunggu'
$amount     = "50000.00"                       # Nominal sesuai kolom payments.amount (format .00)
$statusCode = "200"
$txStatus   = "settlement"                     # Pilihan: settlement | pending | expire | cancel | deny

# Hitung SHA-512 signature_key persis seperti Midtrans:
# SHA512(order_id + status_code + gross_amount + ServerKey)
$raw  = "$orderId$statusCode$amount$serverKey"
$sha  = [System.Security.Cryptography.SHA512]::Create()
$hash = ($sha.ComputeHash([System.Text.Encoding]::UTF8.GetBytes($raw)) | ForEach-Object { $_.ToString("x2") }) -join ""

$body = @{
    order_id           = $orderId
    status_code        = $statusCode
    gross_amount       = $amount
    signature_key      = $hash
    transaction_status = $txStatus
    transaction_id     = "SIM-" + [guid]::NewGuid().ToString().Substring(0, 8)
    payment_type       = "qris"
    fraud_status       = "accept"
} | ConvertTo-Json

Invoke-RestMethod -Uri "$baseUrl/midtrans/webhook" `
    -Method POST `
    -ContentType "application/json" `
    -Body $body
```

### Matriks Pengujian Skenario Simulasi

| Skenario Uji | Perubahan Parameter Skrip | Hasil yang Diharapkan |
| --- | --- | --- |
| **1. Pembayaran Lunas** | `$txStatus = "settlement"`, `$amount` sesuai DB | HTTP `200` (`{"ok": true}`), `payments.status = lunas`, `paid_at` terisi, link Grup WA tampil di halaman tagihan. |
| **2. Pembayaran Gagal / Batal** | `$txStatus = "cancel"` atau `"deny"` | HTTP `200`, `payments.status = gagal`, tombol **Bayar Ulang** muncul di halaman tagihan. |
| **3. Tagihan Kedaluwarsa** | `$txStatus = "expire"` | HTTP `200`, `payments.status = gagal` *(atau `kedaluwarsa` setelah optimasi Tahap 1)*. |
| **4. Signature Palsu (Keamanan)** | Ubah `$serverKey` menjadi salah | HTTP `403 Forbidden`, data di database **tidak berubah**. |
| **5. Nominal Dimanipulasi** | Ubah `$amount` tidak sama dengan `payments.amount` | HTTP `400 Bad Request`, data di database **tidak berubah**. |

---

## Opsi Tambahan: Mode Simulator Built-in Khusus Lokal (`APP_ENV=local`)

Apabila ingin melakukan presentasi/demo di kelas **tanpa internet dan tanpa membuka terminal PowerShell**, aplikasi dapat ditambahkan **halaman simulator lokal** (aktif **hanya** saat `app()->isLocal()` dan `MIDTRANS_SERVER_KEY` belum diisi):
- Saat peserta klik **Bayar Sekarang**, alih-alih menampilkan pesan *"Konfigurasi Midtrans Sandbox belum tersedia"*, sistem menampilkan halaman **Simulasi Pembayaran Lokal** dengan 3 tombol:
  1. **Simulasikan Bayar Lunas (`settlement`)**
  2. **Simulasikan Pembayaran Gagal (`cancel`)**
  3. **Simulasikan Kedaluwarsa (`expire`)**
- Di belakang layar, tombol tersebut memicu handler status pembayaran yang sama persis dengan alur webhook (termasuk pencatatan `paid_at`, `payment_type`, dan `activity_logs`), namun rutenya **otomatis tidak terdaftar** saat `APP_ENV=production` demi keamanan.

---

## Catatan Penting Saat Menguji di Kode Saat Ini

1. **Alur Bayar Ulang:** Seperti dicatat di [`perancangan.md`](perancangan.md) dan [`perancangan_half.md`](perancangan_half.md), pada kode `PesertaController::bayar()` saat ini, klik **Bayar Ulang** pada transaksi `gagal` masih mengirim ulang `order_id` yang sama ke Midtrans Sandbox sehingga Midtrans akan menolak dengan error *duplicate order_id*. Pastikan perbaikan *Bayar Ulang* (membuat baris `Payment` baru dengan `order_id` baru) diterapkan saat pengujian skenario bayar ulang di Sandbox.
2. **Keamanan `.env`:** Jangan pernah menggunakan `MIDTRANS_SERVER_KEY` Production di lingkungan lokal (`localhost`) agar transaksi uji tidak memicu tagihan sungguhan.
