# Menjalankan tunnel HTTPS lokal (ngrok) untuk menerima Webhook Midtrans Sandbox
# Pastikan Laravel sudah berjalan di port 8000 (php artisan serve)

param(
    [int]$Port = 8000
)

$ngrok = Get-Command ngrok -ErrorAction SilentlyContinue
if (-not $ngrok) {
    Write-Error "ngrok tidak ditemukan di PATH. Pastikan Laragon/ngrok sudah terpasang."
    exit 1
}

Write-Host "Menjalankan ngrok tunnel ke http://127.0.0.1:$Port ..." -ForegroundColor Cyan
Write-Host "Setelah muncul URL Forwarding (https://xxxx.ngrok-free.app), tempel URL berikut ke:" -ForegroundColor Yellow
Write-Host "  Dashboard Midtrans Sandbox -> Settings -> Configuration -> Payment Notification URL:" -ForegroundColor Yellow
Write-Host "  https://<domain-ngrok-anda>/midtrans/webhook" -ForegroundColor Green
Write-Host ""

& $ngrok.Source http $Port
