import './bootstrap';
import { initChangePasswordOtp } from './pages/change-password-otp';
import { initPaymentSnap } from './pages/payment-snap';

/**
 * Mencegah double-submit pada form standar saat tombol submit diklik.
 */
function initDoubleSubmitGuard() {
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented || form.dataset.async) {
                return;
            }
            const button = form.querySelector('[type=submit], button:not([type=button])');
            if (button && !button.classList.contains('confirm-delete')) {
                button.disabled = true;
            }
        });
    });
}

/**
 * Mengaktifkan hitung mundur tombol OTP yang ditandai komponen `<x-otp-countdown />`.
 */
function initOtpCountdowns() {
    document.querySelectorAll('[data-otp-countdown]').forEach((el) => {
        const targetId = el.dataset.target;
        const btn = targetId ? document.getElementById(targetId) : null;
        const idleText = el.dataset.idleText || 'Kirim Kode OTP';
        const template = el.dataset.template || 'Tunggu ({s}d)';
        let remaining = parseInt(el.dataset.seconds || '0', 10);

        if (!btn || remaining <= 0) {
            return;
        }

        const render = () => {
            if (remaining > 0) {
                btn.disabled = true;
                btn.textContent = template.replace('{s}', String(remaining));
            } else {
                btn.disabled = false;
                btn.textContent = idleText;
            }
        };

        render();
        const timer = setInterval(() => {
            remaining -= 1;
            render();
            if (remaining <= 0) {
                clearInterval(timer);
            }
        }, 1000);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initDoubleSubmitGuard();
    initOtpCountdowns();
    initChangePasswordOtp();
    initPaymentSnap();
});
