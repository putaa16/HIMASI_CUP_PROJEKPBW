/**
 * Modul halaman tagihan peserta: mengelola popup Midtrans Snap,
 * pemeriksaan status pembayaran berkala (polling), dan tombol cek manual.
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
    let isClosing = false;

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

    const showFeedback = (message, type = '') => {
        if (!feedback) {
            return;
        }
        feedback.textContent = message;
        feedback.className = 'notice' + (type ? ' ' + type : '');
        feedback.style.display = 'block';
    };

    const startPolling = () => {
        if (pollTimer) {
            return;
        }
        pollTimer = setInterval(() => checkStatus(false), 4000);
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
                // Abaikan error saat menutup embed Midtrans yang sudah tertutup
            }
        }
        if (snapContainer) {
            snapContainer.replaceChildren();
        }

        // Midtrans snap.js terkadang mengubah inline overflow secara asinkron saat proses tutup
        unlockPageScroll();
        setTimeout(unlockPageScroll, 120);
        setTimeout(unlockPageScroll, 400);

        isClosing = false;

        if (syncAfterClose && wasOpen) {
            await checkStatus(false, currentOrderId);
        }
    };

    const checkStatus = async (manual = false, preferredOrderId = null, extra = {}) => {
        if (manual) {
            unlockPageScroll();
        }
        if (manual && checkBtn) {
            checkBtn.disabled = true;
            checkBtn.textContent = 'Memeriksa...';
        }

        try {
            const params = new URLSearchParams();
            if (preferredOrderId) params.set('order_id', preferredOrderId);
            if (extra.transaction_id) params.set('transaction_id', extra.transaction_id);
            if (extra.payment_type) params.set('payment_type', extra.payment_type);

            const queryString = params.toString();
            const url = queryString ? `${statusUrl}?${queryString}` : statusUrl;
            const res = await fetch(url, {
                cache: 'no-store',
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();

            if (data.status && data.status !== 'menunggu') {
                location.reload();
                return data.status;
            }
            if (manual) {
                showFeedback(data.message || 'Status masih menunggu pembayaran.', '');
            }
            if (statusEl && data.message) {
                statusEl.textContent = data.message;
            }
            return data.status || 'menunggu';
        } catch (_) {
            if (manual) {
                showFeedback('Gagal memeriksa status pembayaran. Coba lagi.', 'error');
            }
            return 'menunggu';
        } finally {
            if (manual && checkBtn) {
                checkBtn.disabled = false;
                checkBtn.textContent = 'Cek Status Pembayaran';
            }
        }
    };

    const waitForConfirmation = async (preferredOrderId = null, extra = {}) => {
        await closeSnapModal(false);
        if (payBtn) {
            payBtn.disabled = true;
        }
        showFeedback('Pembayaran diterima! Menyinkronkan status dengan Midtrans...', 'success');

        for (let attempt = 0; attempt < 8; attempt += 1) {
            const state = await checkStatus(false, preferredOrderId, extra);
            if (state !== 'menunggu') {
                return;
            }
            await new Promise((resolve) => setTimeout(resolve, 1500));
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
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({}),
            });
            const data = await res.json();

            if (data.already_paid) {
                location.reload();
                return;
            }

            if (!res.ok) {
                unlockPageScroll();
                showFeedback(data.message || 'Gagal menyiapkan pembayaran.', 'error');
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
                        showFeedback('Instruksi pembayaran dibuat. Selesaikan pembayaran lalu klik Cek Status Pembayaran.', '');
                        checkStatus(false, result?.order_id || data.order_id, {
                            transaction_id: result?.transaction_id || '',
                            payment_type: result?.payment_type || '',
                        });
                    },
                    onError: async () => {
                        await closeSnapModal(false);
                        showFeedback('Pembayaran gagal. Silakan klik Bayar Ulang untuk mencoba lagi.', 'error');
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
                        showFeedback('Gagal memuat jendela pembayaran Midtrans. Silakan coba lagi.', 'error');
                    }
                } else {
                    try {
                        window.snap.pay(data.token, callbacks);
                    } catch (_) {
                        unlockPageScroll();
                        showFeedback('Gagal membuka popup pembayaran Midtrans. Silakan coba lagi.', 'error');
                    }
                }
            } else if (data.redirect_url) {
                window.location.href = data.redirect_url;
            } else {
                unlockPageScroll();
                showFeedback(data.message || 'Konfigurasi Midtrans belum lengkap.', 'error');
            }
        } catch (_) {
            unlockPageScroll();
            showFeedback('Tidak dapat terhubung ke server pembayaran.', 'error');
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

    if (initialStatus === 'menunggu') {
        startPolling();
    }
}
