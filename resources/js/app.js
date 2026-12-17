import './bootstrap';
import { initChangePasswordOtp } from './pages/change-password-otp';
import { initPaymentSnap } from './pages/payment-snap';

/**
 * Menampilkan floating toast notification (menggantikan bar notifikasi di atas form).
 */
export function showToast(message, type = 'success', title = null, duration = 3000) {
    const container = document.getElementById('toast-container');
    if (!container || !message) {
        return;
    }

    const isError = type === 'error';
    const resolvedTitle = title || (isError ? 'Perhatian' : 'Berhasil');
    const toast = document.createElement('div');
    toast.className = `toast ${isError ? 'toast-error' : 'toast-success'}`;
    toast.setAttribute('role', isError ? 'alert' : 'status');
    toast.dataset.toast = '1';
    toast.dataset.duration = String(duration);

    const iconSvg = isError
        ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>'
        : '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';

    toast.innerHTML = `
        <div class="toast-icon" aria-hidden="true">${iconSvg}</div>
        <div class="toast-body">
            <strong class="toast-title"></strong>
            <p class="toast-message"></p>
        </div>
        <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">&times;</button>
        <span class="toast-progress" aria-hidden="true"></span>
    `;

    toast.querySelector('.toast-title').textContent = resolvedTitle;
    toast.querySelector('.toast-message').textContent = message;
    container.appendChild(toast);
    bindToastBehavior(toast);
}

function bindToastBehavior(toast) {
    if (toast.dataset.toastBound === '1') {
        return;
    }
    toast.dataset.toastBound = '1';

    const duration = Math.max(1500, parseInt(toast.dataset.duration || '3000', 10));
    const progress = toast.querySelector('.toast-progress');
    if (progress) {
        progress.style.animationDuration = `${duration}ms`;
    }

    let timer = null;
    const dismiss = () => {
        if (toast.classList.contains('is-leaving')) {
            return;
        }
        clearTimeout(timer);
        toast.classList.add('is-leaving');
        setTimeout(() => toast.remove(), 220);
    };

    const startTimer = () => {
        clearTimeout(timer);
        timer = setTimeout(dismiss, duration);
    };

    toast.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);
    toast.addEventListener('mouseenter', () => {
        clearTimeout(timer);
        if (progress) progress.style.animationPlayState = 'paused';
    });
    toast.addEventListener('mouseleave', () => {
        if (progress) progress.style.animationPlayState = 'running';
        startTimer();
    });

    startTimer();
}

function initToasts() {
    window.showToast = showToast;
    document.querySelectorAll('[data-toast="1"]').forEach(bindToastBehavior);
}

/**
 * Mengelola modal konfirmasi kustom untuk logout dan aksi penting lainnya (`data-confirm`).
 */
function initConfirmDialogs() {
    const modal = document.getElementById('confirm-modal');
    const titleEl = document.getElementById('confirm-modal-title');
    const messageEl = document.getElementById('confirm-modal-message');
    const iconEl = document.getElementById('confirm-modal-icon');
    const cancelBtn = document.getElementById('confirm-modal-cancel');
    const okBtn = document.getElementById('confirm-modal-ok');

    if (!modal || !cancelBtn || !okBtn) {
        return;
    }

    let pendingForm = null;

    const closeModal = () => {
        modal.hidden = true;
        modal.classList.remove('is-open');
        if (!document.querySelector('.app-modal-backdrop.is-open')) {
            document.body.style.overflow = '';
        }
        pendingForm = null;
    };

    const openModal = (form) => {
        pendingForm = form;
        const variant = form.dataset.confirmVariant || 'primary';
        if (titleEl) titleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi Tindakan';
        if (messageEl) messageEl.textContent = form.dataset.confirm || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
        okBtn.textContent = form.dataset.confirmLabel || 'Ya, Lanjutkan';
        okBtn.className = variant === 'danger' ? 'btn-danger' : 'btn';
        if (iconEl) {
            iconEl.className = `confirm-modal-icon ${variant === 'danger' ? 'is-danger' : 'is-primary'}`;
        }

        modal.hidden = false;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        okBtn.focus();
    };

    cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    okBtn.addEventListener('click', () => {
        const targetForm = pendingForm;
        closeModal();
        if (!targetForm) {
            return;
        }
        targetForm.dataset.confirmed = '1';
        const submitBtn = targetForm.querySelector('[type=submit], button:not([type=button])');
        if (submitBtn) {
            submitBtn.disabled = true;
        }
        targetForm.submit();
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1') {
                return;
            }
            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
                return;
            }
            event.preventDefault();
            openModal(form);
        });
    });
}

/**
 * Validasi form native HTML5 dengan pesan Bahasa Indonesia profesional serta
 * validasi kesesuaian konfirmasi kata sandi (`data-match`).
 */
function initFormValidation() {
    const buildIndonesianMessage = (input) => {
        if (input.dataset.match) {
            const source = document.getElementById(input.dataset.match);
            if (source && input.value !== '' && input.value !== source.value) {
                return 'Konfirmasi kata sandi tidak cocok. Pastikan kedua kolom kata sandi diisi sama.';
            }
        }

        const v = input.validity;
        if (v.valueMissing) {
            return input.dataset.requiredMsg || 'Kolom ini wajib diisi.';
        }
        if (v.tooShort) {
            return input.dataset.validityMsg || `Isian minimal ${input.minLength} karakter.`;
        }
        if (v.patternMismatch) {
            return input.dataset.validityMsg || 'Format isian belum sesuai ketentuan yang diminta.';
        }
        if (v.typeMismatch) {
            if (input.type === 'url') {
                return 'Masukkan tautan URL yang valid (diawali https:// atau http://).';
            }
            if (input.type === 'email') {
                return 'Masukkan alamat email yang valid.';
            }
            return input.dataset.validityMsg || 'Format isian tidak valid.';
        }
        if (v.rangeUnderflow) {
            return `Nilai minimal yang diperbolehkan adalah ${input.min}.`;
        }
        if (v.rangeOverflow) {
            return `Nilai maksimal yang diperbolehkan adalah ${input.max}.`;
        }
        return '';
    };

    const syncMatchField = (confirmInput) => {
        const sourceId = confirmInput.dataset.match;
        const source = sourceId ? document.getElementById(sourceId) : null;
        if (!source) {
            return;
        }
        if (confirmInput.value !== '' && confirmInput.value !== source.value) {
            confirmInput.setCustomValidity('Konfirmasi kata sandi tidak cocok. Pastikan kedua kolom kata sandi diisi sama.');
        } else {
            confirmInput.setCustomValidity('');
        }
    };

    document.querySelectorAll('input[data-match]').forEach((confirmInput) => {
        const source = document.getElementById(confirmInput.dataset.match);
        const handler = () => syncMatchField(confirmInput);
        confirmInput.addEventListener('input', handler);
        if (source) {
            source.addEventListener('input', handler);
        }
    });

    document.querySelectorAll('form input, form select, form textarea').forEach((field) => {
        field.addEventListener('invalid', () => {
            field.setCustomValidity('');
            const msg = buildIndonesianMessage(field);
            if (msg) {
                field.setCustomValidity(msg);
            }
            field.classList.add('is-invalid');
        });

        const clearInvalid = () => {
            if (field.dataset.match) {
                syncMatchField(field);
            } else {
                field.setCustomValidity('');
            }
            if (field.checkValidity()) {
                field.classList.remove('is-invalid');
            }
        };

        field.addEventListener('input', clearInvalid);
        field.addEventListener('change', clearInvalid);
    });
}

/**
 * Verifikasi kekuatan kata sandi secara live saat pengguna membuat kata sandi baru.
 */
function initPasswordStrength() {
    document.querySelectorAll('[data-password-strength="1"]').forEach((box) => {
        const targetId = box.dataset.target;
        const confirmId = box.dataset.confirmTarget;
        const input = targetId ? document.getElementById(targetId) : null;
        const confirmInput = confirmId ? document.getElementById(confirmId) : null;

        if (!input) {
            return;
        }

        const labelEl = box.querySelector('.pwd-strength-label');
        const barEl = box.querySelector('.pwd-strength-bar');
        const rules = {
            length: box.querySelector('[data-rule="length"]'),
            letter: box.querySelector('[data-rule="letter"]'),
            number: box.querySelector('[data-rule="number"]'),
            match: box.querySelector('[data-rule="match"]'),
        };

        const setRuleState = (el, met, hasValue) => {
            if (!el) return;
            el.classList.toggle('is-met', met);
            el.classList.toggle('is-unmet', hasValue && !met);
        };

        const evaluate = () => {
            const val = input.value || '';
            const hasVal = val.length > 0;
            const hasLen = val.length >= 8;
            const hasLetter = /[A-Za-z]/.test(val);
            const hasNumber = /\d/.test(val);
            const hasUpperLowerOrSymbol = (/[A-Z]/.test(val) && /[a-z]/.test(val)) || /[^A-Za-z0-9]/.test(val) || val.length >= 12;

            setRuleState(rules.length, hasLen, hasVal);
            setRuleState(rules.letter, hasLetter, hasVal);
            setRuleState(rules.number, hasNumber, hasVal);

            if (rules.match && confirmInput) {
                const cVal = confirmInput.value || '';
                const matched = hasVal && cVal.length > 0 && val === cVal;
                setRuleState(rules.match, matched, cVal.length > 0);
            }

            let level = 'empty';
            let text = 'Belum diisi';
            let width = '0%';

            if (hasVal) {
                const score = [hasLen, hasLetter, hasNumber].filter(Boolean).length;
                if (score <= 1) {
                    level = 'weak';
                    text = 'Lemah';
                    width = '30%';
                } else if (score === 2) {
                    level = 'fair';
                    text = 'Cukup — lengkapi syarat';
                    width = '62%';
                } else if (hasUpperLowerOrSymbol) {
                    level = 'strong';
                    text = 'Sangat Kuat';
                    width = '100%';
                } else {
                    level = 'good';
                    text = 'Kuat (Memenuhi Syarat)';
                    width = '84%';
                }
            }

            box.dataset.level = level;
            if (labelEl) labelEl.textContent = text;
            if (barEl) barEl.style.width = width;
        };

        input.addEventListener('input', evaluate);
        if (confirmInput) {
            confirmInput.addEventListener('input', evaluate);
        }
        evaluate();
    });
}

/**
 * Mencegah double-submit pada form standar saat tombol submit diklik.
 */
function initDoubleSubmitGuard() {
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented || form.dataset.async || (form.dataset.confirm && form.dataset.confirmed !== '1')) {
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

/**
 * Mengaktifkan tombol lihat/sembunyikan kata sandi pada seluruh input password.
 */
function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        const inputId = btn.dataset.passwordToggle;
        const input = inputId ? document.getElementById(inputId) : null;
        if (!input) {
            return;
        }

        const iconOpen = btn.querySelector('.icon-eye-open');
        const iconOff = btn.querySelector('.icon-eye-off');

        btn.addEventListener('click', () => {
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            btn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            if (iconOpen) iconOpen.hidden = isHidden;
            if (iconOff) iconOff.hidden = !isHidden;
        });
    });
}

/**
 * Mencegah browser autofill mengisi kredensial lama (mis. akun Super Admin) secara
 * otomatis pada formulir registrasi / tambah pengguna baru.
 */
function initPreventPrefill() {
    document.querySelectorAll('form[data-prevent-prefill="1"]').forEach((form) => {
        const usernameInput = form.querySelector('input[name="username"]');
        const passwordInputs = Array.from(form.querySelectorAll('input[type="password"]'));
        let userInteracted = false;

        form.addEventListener('keydown', () => {
            userInteracted = true;
        }, { once: true });

        form.addEventListener('pointerdown', () => {
            userInteracted = true;
        }, { once: true });

        const clearAutofilled = () => {
            if (userInteracted) {
                return;
            }
            if (usernameInput && usernameInput.dataset.hadOld === '0' && usernameInput.value !== '') {
                usernameInput.value = '';
            }
            passwordInputs.forEach((input) => {
                if (input.value !== '') {
                    input.value = '';
                }
            });
        };

        clearAutofilled();
        setTimeout(clearAutofilled, 80);
        setTimeout(clearAutofilled, 300);
    });
}

/**
 * Mengatur tombol sembunyikan/tampilkan sidebar pada panel pengelola (terbuka secara default).
 */
function initSidebarToggle() {
    const layout = document.querySelector('.admin-layout');
    const toggleBtn = document.querySelector('[data-sidebar-toggle="1"]');
    if (!layout || !toggleBtn) {
        return;
    }

    const labelEl = toggleBtn.querySelector('.sidebar-toggle-label');
    const storageKey = 'himasi_admin_sidebar_hidden';

    const applyState = (hidden) => {
        layout.classList.toggle('is-sidebar-hidden', hidden);
        toggleBtn.setAttribute('aria-expanded', hidden ? 'false' : 'true');
        if (labelEl) {
            labelEl.textContent = hidden ? 'Tampilkan menu' : 'Sembunyikan menu';
        }
    };

    const savedHidden = sessionStorage.getItem(storageKey) === '1';
    applyState(savedHidden);

    toggleBtn.addEventListener('click', () => {
        const nextHidden = !layout.classList.contains('is-sidebar-hidden');
        applyState(nextHidden);
        sessionStorage.setItem(storageKey, nextHidden ? '1' : '0');
    });
}

/**
 * Mengelola modal aplikasi (Tambah & Edit Pengguna) beserta auto-open saat validasi gagal.
 */
function initAppModals() {
    const openAppModal = (modal) => {
        if (!modal) return;
        modal.hidden = false;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 40);
        }
    };

    const closeAppModal = (modal) => {
        if (!modal) return;
        modal.hidden = true;
        modal.classList.remove('is-open');
        if (!document.querySelector('.app-modal-backdrop.is-open, .confirm-modal-backdrop.is-open')) {
            document.body.style.overflow = '';
        }
    };

    document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modalId = trigger.dataset.openModal;
            openAppModal(modalId ? document.getElementById(modalId) : null);
        });
    });

    const editModal = document.getElementById('modal-edit-user');
    const editForm = document.getElementById('edit-user-form');
    if (editModal && editForm) {
        const actionField = document.getElementById('edit-user-action-field');
        const nameInput = document.getElementById('edit-user-name');
        const phoneInput = document.getElementById('edit-user-phone');
        const usernameInput = document.getElementById('edit-user-username');
        const roleSelect = document.getElementById('edit-user-role');
        const passwordInput = document.getElementById('edit-user-password');
        const subEl = document.getElementById('modal-edit-user-sub');

        document.querySelectorAll('[data-open-edit-user="1"]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const action = btn.dataset.action || '';
                const name = btn.dataset.name || '';
                const phone = btn.dataset.phone || '';
                const username = btn.dataset.username || '';
                const role = btn.dataset.role || 'peserta';

                editForm.action = action;
                editForm.dataset.confirm = `Simpan perubahan data pengguna ${username}?`;
                if (actionField) actionField.value = action;
                if (nameInput) nameInput.value = name;
                if (phoneInput) phoneInput.value = phone;
                if (usernameInput) usernameInput.value = username;
                if (roleSelect) roleSelect.value = role;
                if (passwordInput) {
                    passwordInput.value = '';
                    passwordInput.type = 'password';
                }
                if (subEl) subEl.textContent = `Memperbarui akun ${name} (${username}).`;

                openAppModal(editModal);
            });
        });
    }

    document.querySelectorAll('[data-app-modal="1"]').forEach((modal) => {
        modal.querySelectorAll('[data-close-modal]').forEach((closeBtn) => {
            closeBtn.addEventListener('click', () => closeAppModal(modal));
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeAppModal(modal);
            }
        });

        if (modal.dataset.autoOpen === '1') {
            openAppModal(modal);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const confirmOpen = document.querySelector('.confirm-modal-backdrop.is-open');
        if (confirmOpen) return;
        const openModal = document.querySelector('.app-modal-backdrop.is-open');
        if (openModal) {
            closeAppModal(openModal);
        }
    });
}

/**
 * Mengelola daftar input dinamis (tambah/hapus baris narahubung & FAQ pada Kelola Kontak).
 */
function initRepeaterLists() {
    document.querySelectorAll('[data-repeater]').forEach((container) => {
        const list = container.querySelector('[data-repeater-list]');
        const addBtn = container.querySelector('[data-repeater-add]');
        const template = container.querySelector('[data-repeater-template]');
        if (!list || !addBtn || !template) {
            return;
        }

        let nextIndex = parseInt(container.dataset.nextIndex || String(list.children.length), 10);

        const bindRemove = (item) => {
            item.querySelector('[data-repeater-remove]')?.addEventListener('click', () => {
                item.remove();
            });
        };

        list.querySelectorAll('[data-repeater-item]').forEach(bindRemove);

        addBtn.addEventListener('click', () => {
            const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
            nextIndex += 1;

            const wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            const newItem = wrapper.firstElementChild;
            if (!newItem) return;

            list.appendChild(newItem);
            bindRemove(newItem);
            newItem.querySelector('input, textarea')?.focus();
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initToasts();
    initFormValidation();
    initPasswordStrength();
    initAppModals();
    initRepeaterLists();
    initConfirmDialogs();
    initDoubleSubmitGuard();
    initOtpCountdowns();
    initPasswordToggles();
    initPreventPrefill();
    initSidebarToggle();
    initChangePasswordOtp();
    initPaymentSnap();
});
