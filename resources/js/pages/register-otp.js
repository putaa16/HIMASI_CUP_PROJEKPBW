/**
 * Modul halaman registrasi akun peserta:
 * - Menampilkan tombol kirim OTP WhatsApp setelah nomor WhatsApp valid diisi.
 * - Mengirim & memverifikasi kode OTP 6 digit secara AJAX.
 * - Menonaktifkan tombol Daftar sampai nomor WhatsApp pada form terverifikasi.
 */
function normalizeIndonesianPhone(raw) {
    let digits = String(raw || '').replace(/\D/g, '');
    if (digits.startsWith('0')) {
        digits = `62${digits.slice(1)}`;
    } else if (digits.startsWith('8')) {
        digits = `62${digits}`;
    }
    return /^628\d{7,12}$/.test(digits) ? digits : null;
}

export function initRegisterOtp() {
    const form = document.querySelector('form[data-register-otp="1"]');
    if (!form) {
        return;
    }

    const phoneInput = form.querySelector('#phone');
    const otpBox = document.getElementById('register-otp-box');
    const verifiedBadge = document.getElementById('register-otp-verified-badge');
    const requestArea = document.getElementById('register-otp-request-area');
    const sendBtn = document.getElementById('btn-register-send-otp');
    const verifyGroup = document.getElementById('register-otp-verify-group');
    const otpInput = document.getElementById('register-otp-code');
    const verifyBtn = document.getElementById('btn-register-verify-otp');
    const statusEl = document.getElementById('register-otp-status');
    const submitBtn = document.getElementById('btn-register-submit');
    const gateNote = document.getElementById('register-otp-gate-note');

    if (!phoneInput || !otpBox || !sendBtn || !verifyGroup || !otpInput || !verifyBtn || !submitBtn) {
        return;
    }

    const sendUrl = form.dataset.sendUrl || '';
    const verifyUrl = form.dataset.verifyUrl || '';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let verifiedPhone = form.dataset.verifiedPhone || '';
    let sentForPhone = '';
    let remaining = parseInt(form.dataset.cooldown || '0', 10);
    let timer = null;
    let isSending = false;
    let isVerifying = false;

    const setStatus = (message, type = '') => {
        if (!statusEl) {
            return;
        }
        if (!message) {
            statusEl.hidden = true;
            statusEl.textContent = '';
            statusEl.className = 'register-otp-status';
            return;
        }
        statusEl.hidden = false;
        statusEl.textContent = message;
        statusEl.className = `register-otp-status${type ? ` is-${type}` : ''}`;
        statusEl.setAttribute('role', type === 'error' ? 'alert' : 'status');
    };

    const notify = (message, type = 'success') => {
        setStatus(message, type);
        if (typeof window.showToast === 'function') {
            window.showToast(message, type === 'error' ? 'error' : 'success');
        }
    };

    const renderSendButton = () => {
        if (isSending) {
            sendBtn.disabled = true;
            sendBtn.textContent = 'Mengirim OTP...';
            return;
        }
        if (remaining > 0) {
            sendBtn.disabled = true;
            sendBtn.textContent = `Kirim ulang OTP (${remaining}d)`;
            return;
        }
        sendBtn.disabled = false;
        sendBtn.textContent = sentForPhone ? 'Kirim Ulang Kode OTP' : 'Kirim Kode OTP ke WhatsApp';
    };

    const startCountdown = (seconds) => {
        remaining = Math.max(0, parseInt(seconds, 10) || 0);
        renderSendButton();
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
        if (remaining <= 0) {
            return;
        }
        timer = setInterval(() => {
            remaining -= 1;
            renderSendButton();
            if (remaining <= 0) {
                clearInterval(timer);
                timer = null;
            }
        }, 1000);
    };

    const syncUiState = () => {
        const normalized = normalizeIndonesianPhone(phoneInput.value);
        const isCurrentPhoneVerified = Boolean(normalized && verifiedPhone && normalized === verifiedPhone);

        if (isCurrentPhoneVerified) {
            otpBox.hidden = false;
            if (verifiedBadge) verifiedBadge.hidden = false;
            if (requestArea) requestArea.hidden = true;
            verifyGroup.hidden = true;
            sendBtn.setAttribute('aria-expanded', 'false');
            submitBtn.disabled = false;
            submitBtn.removeAttribute('aria-describedby');
            if (gateNote) gateNote.hidden = true;
            setStatus('');
            return;
        }

        // Nomor belum diverifikasi atau diubah setelah verifikasi -> kunci tombol Daftar
        submitBtn.disabled = true;
        if (gateNote) {
            gateNote.hidden = false;
            submitBtn.setAttribute('aria-describedby', 'register-otp-gate-note');
        }

        if (verifiedBadge) verifiedBadge.hidden = true;
        if (requestArea) requestArea.hidden = false;

        if (!normalized) {
            otpBox.hidden = true;
            verifyGroup.hidden = true;
            sendBtn.setAttribute('aria-expanded', 'false');
            sentForPhone = '';
            otpInput.value = '';
            otpInput.removeAttribute('aria-invalid');
            setStatus('');
            renderSendButton();
            return;
        }

        otpBox.hidden = false;

        // Jika nomor diubah dari nomor yang dikirimi OTP sebelumnya, sembunyikan kolom OTP lama
        if (sentForPhone && sentForPhone !== normalized) {
            sentForPhone = '';
            verifyGroup.hidden = true;
            sendBtn.setAttribute('aria-expanded', 'false');
            otpInput.value = '';
            otpInput.removeAttribute('aria-invalid');
            setStatus('');
        }

        renderSendButton();
    };

    const handleSendOtp = async () => {
        const normalized = normalizeIndonesianPhone(phoneInput.value);
        if (!normalized) {
            notify('Masukkan nomor WhatsApp yang valid terlebih dahulu.', 'error');
            phoneInput.focus();
            return;
        }
        if (remaining > 0 || isSending) {
            return;
        }

        isSending = true;
        renderSendButton();
        setStatus('');

        try {
            const res = await fetch(sendUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ phone: phoneInput.value }),
            });
            const data = await res.json().catch(() => ({}));

            isSending = false;

            if (res.ok && data.ok) {
                sentForPhone = data.phone || normalized;
                if (verifiedPhone !== sentForPhone) {
                    verifiedPhone = '';
                }
                verifyGroup.hidden = false;
                sendBtn.setAttribute('aria-expanded', 'true');
                otpInput.value = '';
                otpInput.removeAttribute('aria-invalid');
                startCountdown(data.retry_after || 60);
                notify(data.message || 'Kode OTP 6 digit telah dikirim ke WhatsApp Anda.', 'success');
                otpInput.focus();
            } else {
                notify(data.message || 'Gagal mengirim kode OTP.', 'error');
                if (data.retry_after) {
                    startCountdown(data.retry_after);
                } else {
                    renderSendButton();
                }
            }
        } catch (_) {
            isSending = false;
            notify('Tidak dapat terhubung ke server. Silakan coba lagi.', 'error');
            renderSendButton();
        }
    };

    const handleVerifyOtp = async () => {
        const normalized = normalizeIndonesianPhone(phoneInput.value);
        const code = otpInput.value.replace(/\D/g, '').trim();

        if (!normalized) {
            notify('Masukkan nomor WhatsApp yang valid terlebih dahulu.', 'error');
            phoneInput.focus();
            return;
        }
        if (!/^\d{6}$/.test(code)) {
            otpInput.setAttribute('aria-invalid', 'true');
            notify('Kode OTP harus terdiri dari 6 digit angka.', 'error');
            otpInput.focus();
            return;
        }
        if (isVerifying) {
            return;
        }

        isVerifying = true;
        verifyBtn.disabled = true;
        verifyBtn.textContent = 'Memverifikasi...';
        otpInput.removeAttribute('aria-invalid');

        try {
            const res = await fetch(verifyUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    phone: phoneInput.value,
                    otp: code,
                }),
            });
            const data = await res.json().catch(() => ({}));

            if (res.ok && data.ok) {
                verifiedPhone = data.phone || normalized;
                otpInput.value = '';
                syncUiState();
                if (typeof window.showToast === 'function') {
                    window.showToast(data.message || 'Nomor WhatsApp berhasil diverifikasi.', 'success');
                }
            } else {
                otpInput.setAttribute('aria-invalid', 'true');
                notify(data.message || 'Kode OTP tidak valid.', 'error');
                otpInput.focus();
            }
        } catch (_) {
            notify('Tidak dapat terhubung ke server. Silakan coba lagi.', 'error');
        } finally {
            isVerifying = false;
            verifyBtn.disabled = false;
            verifyBtn.textContent = 'Verifikasi OTP';
        }
    };

    phoneInput.addEventListener('input', syncUiState);
    phoneInput.addEventListener('change', syncUiState);

    sendBtn.addEventListener('click', handleSendOtp);
    verifyBtn.addEventListener('click', handleVerifyOtp);

    otpInput.addEventListener('input', () => {
        const cleaned = otpInput.value.replace(/\D/g, '').slice(0, 6);
        if (otpInput.value !== cleaned) {
            otpInput.value = cleaned;
        }
        otpInput.removeAttribute('aria-invalid');
    });

    otpInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault();
            handleVerifyOtp();
        }
    });

    form.addEventListener('submit', (event) => {
        const normalized = normalizeIndonesianPhone(phoneInput.value);
        if (!normalized || normalized !== verifiedPhone) {
            event.preventDefault();
            notify('Verifikasi OTP WhatsApp terlebih dahulu sebelum menekan tombol Daftar.', 'error');
            if (verifyGroup.hidden) {
                sendBtn.focus();
            } else {
                otpInput.focus();
            }
        }
    });

    if (remaining > 0) {
        startCountdown(remaining);
    }

    syncUiState();
}
