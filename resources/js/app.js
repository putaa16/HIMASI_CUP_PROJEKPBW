import './bootstrap';
import { initChangePasswordOtp } from './pages/change-password-otp';
import { initPaymentSnap } from './pages/payment-snap';
import { initRegisterOtp } from './pages/register-otp';

/**
 * Menampilkan floating toast notification (menggantikan bar notifikasi di atas form).
 */
export function showToast(message, type = 'success', title = null, duration = null) {
    const container = document.getElementById('toast-container');
    if (!container || !message) {
        return;
    }

    const isError = type === 'error';
    const resolvedDuration = duration ?? (isError ? 5500 : 3000);
    const resolvedTitle = title || (isError ? 'Perhatian' : 'Berhasil');
    const toast = document.createElement('div');
    toast.className = `toast ${isError ? 'toast-error' : 'toast-success'}`;
    toast.setAttribute('role', isError ? 'alert' : 'status');
    toast.dataset.toast = '1';
    toast.dataset.duration = String(resolvedDuration);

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
 * Helper aksesibilitas modal: menahan fokus keyboard (Tab/Shift+Tab) di dalam dialog aktif.
 */
function trapModalTabKey(modal, event) {
    if (event.key !== 'Tab' || !modal.classList.contains('is-open')) {
        return;
    }

    const focusables = Array.from(
        modal.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )
    ).filter((el) => el.offsetParent !== null);

    if (focusables.length === 0) {
        event.preventDefault();
        return;
    }

    const first = focusables[0];
    const last = focusables[focusables.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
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

    let pendingAction = null;
    let lastFocused = null;

    const closeModal = (restoreFocus = true) => {
        modal.hidden = true;
        modal.classList.remove('is-open');
        if (!document.querySelector('.app-modal-backdrop.is-open')) {
            document.body.style.overflow = '';
        }
        pendingAction = null;
        if (restoreFocus && lastFocused && typeof lastFocused.focus === 'function' && document.contains(lastFocused)) {
            lastFocused.focus();
        }
        lastFocused = null;
    };

    const openDialog = ({ title, message, label, variant = 'primary', onConfirm }) => {
        lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        pendingAction = onConfirm;
        if (titleEl) titleEl.textContent = title || 'Konfirmasi Tindakan';
        if (messageEl) messageEl.textContent = message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
        okBtn.textContent = label || 'Ya, Lanjutkan';
        const btnClassMap = { danger: 'btn-danger', warning: 'btn-warning', primary: 'btn' };
        const iconClassMap = { danger: 'is-danger', warning: 'is-warning', primary: 'is-primary' };
        okBtn.className = btnClassMap[variant] || 'btn';
        if (iconEl) {
            iconEl.className = `confirm-modal-icon ${iconClassMap[variant] || 'is-primary'}`;
        }

        modal.hidden = false;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        okBtn.focus();
    };

    window.openConfirmDialog = openDialog;

    const openModal = (form) => {
        openDialog({
            title: form.dataset.confirmTitle || 'Konfirmasi Tindakan',
            message: form.dataset.confirm || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
            label: form.dataset.confirmLabel || 'Ya, Lanjutkan',
            variant: form.dataset.confirmVariant || 'primary',
            onConfirm: () => {
                form.dataset.confirmed = '1';
                const submitBtn = form.querySelector('[type=submit], button:not([type=button])');
                if (submitBtn) {
                    submitBtn.disabled = true;
                }
                form.submit();
            },
        });
    };

    cancelBtn.addEventListener('click', () => closeModal(true));
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal(true);
        }
    });
    modal.addEventListener('keydown', (event) => trapModalTabKey(modal, event));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal(true);
        }
    });

    okBtn.addEventListener('click', () => {
        const action = pendingAction;
        closeModal(false);
        if (typeof action === 'function') {
            action();
        }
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

    const validateFileLimit = (fileInput, announce = false) => {
        const maxKb = parseInt(fileInput.dataset.maxKb || '0', 10);
        if (!maxKb || !fileInput.files || fileInput.files.length === 0) {
            fileInput.setCustomValidity('');
            return true;
        }

        const file = fileInput.files[0];
        if (file.size > maxKb * 1024) {
            const maxMb = maxKb >= 1024 ? `${Math.round((maxKb / 1024) * 10) / 10} MB` : `${maxKb} KB`;
            const label = fileInput.dataset.maxLabel || 'berkas';
            const msg = `Ukuran ${label} melebihi batas maksimal ${maxMb}. Pilih berkas yang lebih kecil.`;
            fileInput.setCustomValidity(msg);
            fileInput.classList.add('is-invalid');
            if (announce) {
                showToast(msg, 'error');
            }
            return false;
        }

        fileInput.setCustomValidity('');
        fileInput.classList.remove('is-invalid');
        return true;
    };

    const bindFieldValidation = (field) => {
        if (field.dataset.validationBound === '1') {
            return;
        }
        field.dataset.validationBound = '1';

        field.addEventListener('invalid', () => {
            if (field.type === 'file' && field.dataset.maxKb && !validateFileLimit(field, false)) {
                return;
            }
            if (field.tagName === 'TEXTAREA' && field.required && field.value.trim() === '') {
                field.setCustomValidity(field.dataset.requiredMsg || 'Kolom ini wajib diisi.');
                field.classList.add('is-invalid');
                return;
            }
            field.setCustomValidity('');
            const msg = buildIndonesianMessage(field);
            if (msg) {
                field.setCustomValidity(msg);
            }
            field.classList.add('is-invalid');
        });

        const clearInvalid = (event) => {
            if (field.type === 'file' && field.dataset.maxKb) {
                validateFileLimit(field, event.type === 'change');
                return;
            }
            if (field.tagName === 'TEXTAREA' && field.required && field.value.length > 0 && field.value.trim() === '') {
                field.setCustomValidity('Isian tidak boleh hanya berisi spasi.');
                field.classList.add('is-invalid');
                return;
            }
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
    };

    window.bindFormValidationScope = (root) => {
        root.querySelectorAll('input, select, textarea').forEach(bindFieldValidation);
    };

    document.querySelectorAll('form input, form select, form textarea').forEach(bindFieldValidation);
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
        toggleBtn.setAttribute('aria-label', hidden ? 'Tampilkan menu' : 'Sembunyikan menu');
        if (labelEl) {
            labelEl.textContent = hidden ? 'Menu' : 'Menu';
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
    const openerMap = new WeakMap();

    const openAppModal = (modal) => {
        if (!modal) return;
        if (document.activeElement instanceof HTMLElement) {
            openerMap.set(modal, document.activeElement);
        }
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
        const previous = openerMap.get(modal);
        if (previous && typeof previous.focus === 'function' && document.contains(previous)) {
            previous.focus();
        }
        openerMap.delete(modal);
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
        const emailInput = document.getElementById('edit-user-email');
        const phoneInput = document.getElementById('edit-user-phone');
        const usernameInput = document.getElementById('edit-user-username');
        const roleSelect = document.getElementById('edit-user-role');
        const passwordInput = document.getElementById('edit-user-password');
        const subEl = document.getElementById('modal-edit-user-sub');

        document.querySelectorAll('[data-open-edit-user="1"]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const action = btn.dataset.action || '';
                const name = btn.dataset.name || '';
                const email = btn.dataset.email || '';
                const phone = btn.dataset.phone || '';
                const username = btn.dataset.username || '';
                const role = btn.dataset.role || 'peserta';

                editForm.action = action;
                editForm.dataset.confirm = `Simpan perubahan data pengguna ${username}?`;
                if (actionField) actionField.value = action;
                if (nameInput) nameInput.value = name;
                if (emailInput) emailInput.value = email;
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

        modal.addEventListener('keydown', (event) => trapModalTabKey(modal, event));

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
 * Mengelola daftar input dinamis (tambah/hapus baris narahubung & FAQ pada Kelola Pengaturan)
 * lengkap dengan konfirmasi hapus, notifikasi toast, batas maksimal, dan validasi dinamis.
 */
function initRepeaterLists() {
    document.querySelectorAll('[data-repeater]').forEach((container) => {
        const list = container.querySelector('[data-repeater-list]');
        const addBtn = container.querySelector('[data-repeater-add]');
        const template = container.querySelector('[data-repeater-template]');
        if (!list || !addBtn || !template) {
            return;
        }

        const label = container.dataset.repeaterLabel || 'item';
        const maxItems = parseInt(container.dataset.maxItems || '20', 10);
        let nextIndex = parseInt(container.dataset.nextIndex || String(list.children.length), 10);

        const performRemove = (item, itemName) => {
            item.remove();
            const suffix = itemName ? ` "${itemName}"` : '';
            showToast(
                `${label}${suffix} dihapus dari daftar. Klik Simpan Semua Pengaturan untuk menerapkan perubahan.`,
                'success',
                `${label} Dihapus`,
                4000
            );
        };

        const bindRemove = (item) => {
            item.querySelector('[data-repeater-remove]')?.addEventListener('click', () => {
                const titleInput = item.querySelector('[data-repeater-title]');
                const rawTitle = titleInput ? titleInput.value.trim() : '';
                const shortTitle = rawTitle.length > 60 ? `${rawTitle.slice(0, 57)}...` : rawTitle;
                const targetText = shortTitle ? `${label} "${shortTitle}"` : `baris ${label.toLowerCase()} ini`;

                if (typeof window.openConfirmDialog === 'function') {
                    window.openConfirmDialog({
                        title: `Hapus ${label}`,
                        message: `Apakah Anda yakin ingin menghapus ${targetText} dari daftar? Perubahan akan tersimpan permanen setelah Anda menekan Simpan Semua Pengaturan.`,
                        label: `Ya, Hapus ${label}`,
                        variant: 'danger',
                        onConfirm: () => performRemove(item, shortTitle),
                    });
                } else {
                    performRemove(item, shortTitle);
                }
            });
        };

        list.querySelectorAll('[data-repeater-item]').forEach(bindRemove);

        addBtn.addEventListener('click', () => {
            const currentCount = list.querySelectorAll('[data-repeater-item]').length;
            if (maxItems > 0 && currentCount >= maxItems) {
                showToast(`Maksimal ${maxItems} ${label.toLowerCase()} yang dapat ditambahkan.`, 'error');
                return;
            }

            const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
            nextIndex += 1;

            const wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            const newItem = wrapper.firstElementChild;
            if (!newItem) return;

            list.appendChild(newItem);
            bindRemove(newItem);
            if (typeof window.bindFormValidationScope === 'function') {
                window.bindFormValidationScope(newItem);
            }
            newItem.querySelector('input, textarea')?.focus();
        });
    });
}

/**
 * Memperbarui panel tabel (filter, reset, pagination) secara in-place tanpa memuat ulang halaman
 * sehingga posisi scroll tetap berada di area tabel (tidak meloncat kembali ke atas).
 */
function initAsyncTablePanels() {
    document.querySelectorAll('[data-async-table="1"]').forEach((panel) => {
        const panelId = panel.id;
        if (!panelId) {
            return;
        }

        const exportKeys = (panel.dataset.exportKeys || '')
            .split(',')
            .map((k) => k.trim())
            .filter(Boolean);

        const syncExportLinks = (sourceUrl) => {
            const parsed = new URL(sourceUrl, window.location.origin);
            document.querySelectorAll('[data-sync-export="1"]').forEach((link) => {
                const base = link.dataset.exportBase;
                const format = link.dataset.exportFormat;
                if (!base) return;
                const nextUrl = new URL(base, window.location.origin);
                exportKeys.forEach((key) => {
                    const val = parsed.searchParams.get(key);
                    if (val !== null && val !== '') {
                        nextUrl.searchParams.set(key, val);
                    }
                });
                if (format) {
                    nextUrl.searchParams.set('format', format);
                }
                link.setAttribute('href', nextUrl.toString());
            });
        };

        let activeController = null;

        const loadPanelUrl = async (targetUrl) => {
            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();
            panel.classList.add('is-table-loading');
            panel.setAttribute('aria-busy', 'true');

            try {
                const res = await fetch(targetUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: activeController.signal,
                });

                if (!res.ok) {
                    window.location.href = targetUrl;
                    return;
                }

                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const freshPanel = doc.getElementById(panelId);

                if (!freshPanel) {
                    window.location.href = targetUrl;
                    return;
                }

                panel.innerHTML = freshPanel.innerHTML;
                syncExportLinks(targetUrl);

                const cleanHistoryUrl = new URL(targetUrl, window.location.origin);
                cleanHistoryUrl.hash = '';
                window.history.replaceState({}, '', cleanHistoryUrl.pathname + cleanHistoryUrl.search);
            } catch (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                window.location.href = targetUrl;
            } finally {
                panel.classList.remove('is-table-loading');
                panel.removeAttribute('aria-busy');
            }
        };

        panel.addEventListener('submit', (event) => {
            const form = event.target.closest('form.filterbar');
            if (!form) {
                return;
            }
            event.preventDefault();
            const baseAction = (form.getAttribute('action') || window.location.pathname).split('#')[0];
            const url = new URL(baseAction, window.location.origin);
            const params = new URLSearchParams();
            new FormData(form).forEach((value, key) => {
                const str = String(value).trim();
                if (str !== '') {
                    params.set(key, str);
                }
            });
            url.search = params.toString();
            loadPanelUrl(url.toString());
        });

        panel.addEventListener('click', (event) => {
            const link = event.target.closest('.filterbar a, .group-tabs a, .admin-pagination a');
            if (!link || !link.href) {
                return;
            }
            event.preventDefault();
            loadPanelUrl(link.href);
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
    initRegisterOtp();
    initDoubleSubmitGuard();
    initOtpCountdowns();
    initPasswordToggles();
    initPreventPrefill();
    initSidebarToggle();
    initAsyncTablePanels();
    initChangePasswordOtp();
    initPaymentSnap();
});
