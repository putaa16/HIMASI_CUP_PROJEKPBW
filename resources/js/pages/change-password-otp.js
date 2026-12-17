/**
 * Modul halaman ganti password: kirim permintaan OTP WhatsApp secara AJAX
 * dan kelola hitung mundur cooldown pada tombol kirim ulang.
 */
export function initChangePasswordOtp() {
    const form = document.querySelector('[data-otp-ajax="1"]');
    if (!form) {
        return;
    }

    const btn = document.getElementById('btn-send-otp');
    const feedback = document.getElementById('otp-feedback');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let remaining = parseInt(form.dataset.cooldown || '0', 10);
    let timer = null;

    const renderButton = () => {
        if (!btn) {
            return;
        }
        if (remaining > 0) {
            btn.disabled = true;
            btn.textContent = `Kirim ulang OTP (${remaining}d)`;
        } else {
            btn.disabled = false;
            btn.textContent = 'Kirim Kode OTP ke WhatsApp';
        }
    };

    const startCountdown = (seconds) => {
        remaining = Math.max(0, parseInt(seconds, 10) || 0);
        renderButton();
        if (timer) {
            clearInterval(timer);
        }
        if (remaining <= 0) {
            return;
        }
        timer = setInterval(() => {
            remaining -= 1;
            renderButton();
            if (remaining <= 0) {
                clearInterval(timer);
            }
        }, 1000);
    };

    const showFeedback = (message, type = '') => {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type === 'error' ? 'error' : 'success');
            return;
        }
        if (!feedback) {
            return;
        }
        feedback.textContent = message;
        feedback.className = 'notice' + (type ? ' ' + type : '');
        feedback.style.display = 'block';
    };

    if (remaining > 0) {
        startCountdown(remaining);
    }

    if (!btn) {
        return;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (remaining > 0) {
            return;
        }

        btn.disabled = true;
        btn.textContent = 'Mengirim OTP...';

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
            });
            const data = await res.json();

            if (res.ok && data.ok) {
                showFeedback(data.message || 'Kode OTP dikirim ke WhatsApp Anda.', 'success');
                startCountdown(data.retry_after || 60);
            } else {
                showFeedback(data.message || 'Gagal mengirim kode OTP.', 'error');
                if (data.retry_after) {
                    startCountdown(data.retry_after);
                } else {
                    btn.disabled = false;
                    btn.textContent = 'Kirim Kode OTP ke WhatsApp';
                }
            }
        } catch (_) {
            showFeedback('Tidak dapat terhubung ke server. Silakan coba lagi.', 'error');
            btn.disabled = false;
            btn.textContent = 'Kirim Kode OTP ke WhatsApp';
        }
    });
}
