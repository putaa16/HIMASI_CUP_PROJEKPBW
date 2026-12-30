/**
 * Modul halaman tagihan peserta: mengelola jendela pembayaran daring,
 * pemeriksaan status pembayaran berkala yang aman dari rate limit, dan tombol cek manual.
 */
export function initPaymentSnap() {
    const root = document.querySelector('[data-payment-snap="1"]');
    if (!root) {
        return;
    }

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const statusUrl = root.dataset.statusUrl || '';
    const payUrl = root.dataset.payUrl || '';
    const initialStatus = root.dataset.paymentStatus || 'menunggu';
    const hasSnapToken = root.dataset.hasToken === '1';

    const feedback = document.getElementById('snap-feedback');
    const statusEl = document.getElementById('payment-status');
    const orderIdEl = document.getElementById('order-id-label');
    const payForm = document.getElementById('pay-form');
    const payBtn = document.getElementById('btn-pay');
    const checkBtn = document.getElementById('btn-check-status');
    const snapModal = document.getElementById('snap-modal');
    const snapModalOrder = document.getElementById('snap-modal-order');
    const snapModalClose = document.getElementById('snap-modal-close');
    const snapContainer = document.getElementById('snap-container');

    let currentOrderId = orderIdEl?.textContent?.trim() || null;
    let pollTimer = null;
    let manualCooldownTimer = null;
    let pausedUntil = 0;
    let isClosing = false;
    let isChecking = false;

    const unlockPageScroll = () => {
        document.body.style.overflow = '';
        document.body.style.overflowY = '';
        document.body.style.position = '';
        document.body.style.top = '';
        document.body.style.width = '';
        document.documentElement.style.overflow = '';
        document.documentElement.style.overflowY = '';
        document.body.classList.remove('snap-scroll-locked');
    };

    const lockPageScroll = () => {
        document.body.style.overflow = 'hidden';
        document.body.classList.add('snap-scroll-locked');
    };

    const formatTimeNow = () => {
        const now = new Date();
        return now.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        });
    };

    const showFeedback = (message, type = '', toast = false) => {
        if (feedback && message) {
            feedback.textContent = message;
            feedback.className = 'notice' + (type ? ' ' + type : '');
            feedback.style.display = 'block';
        }
        if (toast && typeof window.showToast === 'function' && message) {
            window.showToast(message, type === 'error' ? 'error' : 'success');
        }
    };

    const setStatusText = (message, withTimestamp = false) => {
        if (!statusEl || !message) {
            return;
        }
        statusEl.textContent = withTimestamp
            ? `Diperiksa pukul ${formatTimeNow()} — ${message}`
            : message;
    };

    const startManualCooldown = (seconds) => {
        if (!checkBtn) {
            return;
        }
        if (manualCooldownTimer) {
            clearInterval(manualCooldownTimer);
            manualCooldownTimer = null;
        }
        let remaining = Math.max(0, Math.ceil(seconds));
        if (remaining <= 0) {
            checkBtn.disabled = false;
            checkBtn.textContent = 'Cek Status Pembayaran';
            return;
        }
        checkBtn.disabled = true;
        checkBtn.textContent = `Tunggu sebentar (${remaining}d)`;
        manualCooldownTimer = setInterval(() => {
            remaining -= 1;
            if (remaining <= 0) {
                clearInterval(manualCooldownTimer);
                manualCooldownTimer = null;
                checkBtn.disabled = false;
                checkBtn.textContent = 'Cek Status Pembayaran';
            } else {
                checkBtn.textContent = `Tunggu sebentar (${remaining}d)`;
            }
        }, 1000);
    };

    const startPolling = () => {
        if (pollTimer) {
            return;
        }
        // Polling tenang setiap 12 detik & jeda otomatis saat tab tidak aktif agar aman dari rate limit
        pollTimer = setInterval(() => {
            if (document.hidden || Date.now() < pausedUntil) {
                return;
            }
            checkStatus(false);
        }, 12000);
    };

    const closeSnapModal = async (syncAfterClose = true) => {
        if (isClosing) {
            unlockPageScroll();
            return;
        }
        isClosing = true;

        const wasOpen = Boolean(snapModal && snapModal.classList.contains('is-open'));
        if (snapModal) {
            snapModal.classList.remove('is-open');
        }
        unlockPageScroll();

        if (typeof window.snap?.hide === 'function') {
            try {
                window.snap.hide();
            } catch (_) {
                // Abaikan error saat menutup jendela pembayaran yang sudah tertutup
            }
        }
        if (snapContainer) {
            snapContainer.replaceChildren();
        }

        unlockPageScroll();
        setTimeout(unlockPageScroll, 120);
        setTimeout(unlockPageScroll, 400);

        isClosing = false;

        if (syncAfterClose && wasOpen) {
            await checkStatus(false, currentOrderId);
        }
    };

    const checkStatus = async (manual = false, preferredOrderId = null, extra = {}) => {
        if (isChecking) {
            return 'menunggu';
        }
        if (!manual && Date.now() < pausedUntil) {
            return 'menunggu';
        }

        isChecking = true;
        if (manual) {
            unlockPageScroll();
            if (checkBtn) {
                checkBtn.disabled = true;
                checkBtn.textContent = 'Memeriksa status...';
            }
        }

        let nextCooldownSeconds = manual ? 3 : 0;

        try {
            const params = new URLSearchParams();
            if (preferredOrderId) params.set('order_id', preferredOrderId);
            if (extra.transaction_id) params.set('transaction_id', extra.transaction_id);
            if (extra.payment_type) params.set('payment_type', extra.payment_type);

            const queryString = params.toString();
            const url = queryString ? `${statusUrl}?${queryString}` : statusUrl;
            const res = await fetch(url, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            const data = await res.json().catch(() => ({}));

            if (res.status === 429) {
                const retryAfter = Math.max(
                    5,
                    parseInt(data.retry_after || res.headers.get('Retry-After') || '20', 10) || 20
                );
                pausedUntil = Date.now() + retryAfter * 1000;
                const friendlyMsg = `Terlalu sering memeriksa status pembayaran. Mohon tunggu ${retryAfter} detik lalu coba lagi.`;
                if (manual) {
                    showFeedback(friendlyMsg, 'error', true);
                    nextCooldownSeconds = Math.min(retryAfter, 60);
                }
                setStatusText(friendlyMsg, false);
                return 'menunggu';
            }

            if (!res.ok) {
                const errMsg = data.message || 'Status pembayaran belum dapat diperiksa saat ini. Silakan coba lagi sebentar.';
                if (manual) {
                    showFeedback(errMsg, 'error', true);
                }
                return 'menunggu';
            }

            if (data.status && data.status !== 'menunggu') {
                if (data.status === 'lunas') {
                    showFeedback('Pembayaran berhasil dikonfirmasi lunas! Memuat ulang halaman...', 'success', true);
                }
                location.reload();
                return data.status;
            }

            const statusMsg = data.message || 'Pembayaran masih menunggu diselesaikan.';
            if (manual) {
                showFeedback(statusMsg, '', false);
            }
            setStatusText(statusMsg, true);
            return data.status || 'menunggu';
        } catch (_) {
            if (manual) {
                showFeedback('Tidak dapat terhubung ke server untuk memeriksa status. Periksa koneksi internet Anda.', 'error', true);
            }
            return 'menunggu';
        } finally {
            isChecking = false;
            if (manual && checkBtn) {
                startManualCooldown(nextCooldownSeconds);
            }
        }
    };

    const waitForConfirmation = async (preferredOrderId = null, extra = {}) => {
        await closeSnapModal(false);
        if (payBtn) {
            payBtn.disabled = true;
        }
        showFeedback('Pembayaran diterima! Sedang memverifikasi status pembayaran Anda...', 'success', true);

        for (let attempt = 0; attempt < 6; attempt += 1) {
            const state = await checkStatus(false, preferredOrderId, extra);
            if (state !== 'menunggu') {
                return;
            }
            await new Promise((resolve) => setTimeout(resolve, 2000));
        }
        location.reload();
    };

    const openSnapPopup = async (endpoint, triggerBtn, busyLabel, defaultLabel) => {
        if (triggerBtn) {
            triggerBtn.disabled = true;
            triggerBtn.textContent = busyLabel;
        }

        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({}),
            });
            const data = await res.json().catch(() => ({}));

            if (data.already_paid) {
                location.reload();
                return;
            }

            if (res.status === 429) {
                const retryAfter = Math.max(
                    5,
                    parseInt(data.retry_after || res.headers.get('Retry-After') || '20', 10) || 20
                );
                unlockPageScroll();
                showFeedback(
                    `Terlalu banyak percobaan membuka pembayaran. Silakan tunggu ${retryAfter} detik lalu coba lagi.`,
                    'error',
                    true
                );
                return;
            }

            if (!res.ok) {
                unlockPageScroll();
                showFeedback(data.message || 'Gagal menyiapkan pembayaran. Silakan coba beberapa saat lagi.', 'error', true);
                return;
            }

            if (data.order_id) {
                currentOrderId = data.order_id;
                if (orderIdEl) orderIdEl.textContent = data.order_id;
                if (snapModalOrder) snapModalOrder.textContent = data.order_id;
            }

            if (data.token && typeof window.snap !== 'undefined') {
                startPolling();

                const callbacks = {
                    onSuccess: (result) => {
                        waitForConfirmation(result?.order_id || data.order_id, {
                            transaction_id: result?.transaction_id || '',
                            payment_type: result?.payment_type || '',
                        });
                    },
                    onPending: (result) => {
                        showFeedback('Instruksi pembayaran telah dibuat. Selesaikan pembayaran lalu klik Cek Status Pembayaran.', '');
                        checkStatus(false, result?.order_id || data.order_id, {
                            transaction_id: result?.transaction_id || '',
                            payment_type: result?.payment_type || '',
                        });
                    },
                    onError: async () => {
                        await closeSnapModal(false);
                        showFeedback('Pembayaran gagal diproses. Silakan klik Bayar Ulang untuk mencoba lagi.', 'error', true);
                        checkStatus(false, data.order_id);
                    },
                    onClose: () => {
                        closeSnapModal(true);
                    },
                };

                if (typeof window.snap.embed === 'function' && snapModal && snapContainer) {
                    snapContainer.replaceChildren();
                    snapModal.classList.add('is-open');
                    lockPageScroll();
                    try {
                        window.snap.embed(data.token, {
                            embedId: 'snap-container',
                            ...callbacks,
                        });
                    } catch (_) {
                        await closeSnapModal(false);
                        showFeedback('Gagal memuat jendela pembayaran. Silakan muat ulang halaman dan coba lagi.', 'error', true);
                    }
                } else {
                    try {
                        window.snap.pay(data.token, callbacks);
                    } catch (_) {
                        unlockPageScroll();
                        showFeedback('Gagal membuka jendela pembayaran. Silakan muat ulang halaman dan coba lagi.', 'error', true);
                    }
                }
            } else if (data.redirect_url) {
                window.location.href = data.redirect_url;
            } else {
                unlockPageScroll();
                showFeedback(data.message || 'Layanan pembayaran daring belum aktif. Silakan hubungi panitia.', 'error', true);
            }
        } catch (_) {
            unlockPageScroll();
            showFeedback('Tidak dapat terhubung ke layanan pembayaran. Periksa koneksi internet Anda.', 'error', true);
        } finally {
            if (triggerBtn) {
                triggerBtn.disabled = false;
                triggerBtn.textContent = defaultLabel;
            }
        }
    };

    window.addEventListener('pageshow', unlockPageScroll);

    if (snapModalClose) {
        snapModalClose.addEventListener('click', () => closeSnapModal(true));
    }
    if (snapModal) {
        snapModal.addEventListener('click', (event) => {
            if (event.target === snapModal) {
                closeSnapModal(true);
            }
        });
    }
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSnapModal(true);
        }
    });

    if (payForm && typeof window.snap !== 'undefined') {
        const defaultPayText = payBtn ? payBtn.textContent : 'Bayar Sekarang';
        payForm.addEventListener('submit', (event) => {
            event.preventDefault();
            openSnapPopup(payUrl, payBtn, 'Membuka pembayaran...', defaultPayText);
        });
    }

    if (checkBtn) {
        checkBtn.addEventListener('click', () => checkStatus(true));
    }

    // Hanya polling otomatis jika peserta sudah sempat membuka metode pembayaran (sudah ada token)
    if (initialStatus === 'menunggu' && hasSnapToken) {
        startPolling();
    }
}
