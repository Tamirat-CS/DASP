/**
 * Presentation Layer Client-Side JavaScript
 * Proposal Section 7.6 & 10.1 (Live validation, password meter, upload previews, 4-step wizard)
 */

function toggleMobileNav() {
    const nav = document.getElementById('mainNav');
    if (nav) {
        nav.classList.toggle('open');
    }
}

function toggleDisabilityField() {
    const select = document.getElementById('has_disability');
    const group = document.getElementById('disabilityDescriptionGroup');
    const desc = document.getElementById('disability_description');
    if (!select || !group || !desc) {
        return;
    }
    if (select.value === 'Yes') {
        group.style.display = 'block';
        desc.setAttribute('required', 'required');
    } else {
        group.style.display = 'none';
        desc.removeAttribute('required');
    }
}

function setFieldError(field, message) {
    if (!field) return;
    clearFieldError(field);
    field.classList.add('is-invalid');
    const err = document.createElement('span');
    err.className = 'field-error-msg';
    err.textContent = message;
    field.parentNode.appendChild(err);
}

function clearFieldError(field) {
    if (!field || !field.parentNode) return;
    field.classList.remove('is-invalid');
    const old = field.parentNode.querySelector('.field-error-msg');
    if (old) old.remove();
}

function showWizardStep(targetStep) {
    const panels = document.querySelectorAll('.wizard-panel');
    const indicators = document.querySelectorAll('.wizard-step');
    if (!panels.length) {
        return;
    }

    panels.forEach(function (panel) {
        const step = Number(panel.getAttribute('data-step-panel'));
        panel.classList.toggle('active', step === targetStep);
    });

    indicators.forEach(function (ind) {
        const step = Number(ind.getAttribute('data-step-indicator'));
        ind.classList.toggle('active', step === targetStep);
        ind.classList.toggle('completed', step < targetStep);
    });

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function validateWizardStep(step) {
    const panel = document.querySelector('.wizard-panel[data-step-panel="' + step + '"]');
    if (!panel) {
        return true;
    }

    const fields = panel.querySelectorAll('input, select, textarea');
    for (const field of fields) {
        clearFieldError(field);
        if (field.offsetParent === null && field.type !== 'hidden') {
            continue; // skip hidden conditional field when Disability = No
        }
        if (!field.checkValidity()) {
            setFieldError(field, field.validationMessage || 'Please complete this required field correctly.');
            field.focus();
            return false;
        }
    }

    if (step === 1) {
        const fullNameEl = document.getElementById('full_name');
        const fullName = fullNameEl?.value.trim() || '';
        if (fullNameEl && (!/\S+\s+\S+/.test(fullName) || /\d/.test(fullName))) {
            setFieldError(fullNameEl, 'Please enter your full name (first and last name, letters only).');
            fullNameEl.focus();
            return false;
        }

        const nidNumEl = document.getElementById('national_id_number');
        const nidNum = nidNumEl?.value.trim() || '';
        if (nidNumEl && !/^[A-Za-z0-9\-\/]{6,50}$/.test(nidNum)) {
            setFieldError(nidNumEl, 'National ID must be 6-50 characters (letters, digits, hyphens, or slashes).');
            nidNumEl.focus();
            return false;
        }

        const nidPdf = document.getElementById('national_id_pdf');
        if (nidPdf && nidPdf.files && nidPdf.files[0]) {
            const f = nidPdf.files[0];
            if (!f.name.toLowerCase().endsWith('.pdf')) {
                setFieldError(nidPdf, 'National ID scan must be a PDF file (.pdf).');
                nidPdf.focus();
                return false;
            }
            if (f.size > 5 * 1024 * 1024) {
                setFieldError(nidPdf, 'National ID PDF file must not exceed 5 MB.');
                nidPdf.focus();
                return false;
            }
        }

        const photo = document.getElementById('alumni_photo');
        if (photo && photo.files && photo.files[0]) {
            const p = photo.files[0];
            const lower = p.name.toLowerCase();
            if (!lower.endsWith('.jpg') && !lower.endsWith('.jpeg') && !lower.endsWith('.png')) {
                setFieldError(photo, 'Alumni photo must be a JPG or PNG image.');
                photo.focus();
                return false;
            }
            if (p.size > 3 * 1024 * 1024) {
                setFieldError(photo, 'Alumni photo must not exceed 3 MB.');
                photo.focus();
                return false;
            }
        }
    }

    if (step === 2) {
        const phoneEl = document.getElementById('phone');
        const phone = phoneEl?.value.trim() || '';
        if (phoneEl && !/^\+?[0-9][0-9\s\-]{7,18}[0-9]$/.test(phone)) {
            setFieldError(phoneEl, 'Enter a valid phone number (e.g., +251911223344 or 0911223344).');
            phoneEl.focus();
            return false;
        }
        const hasDisability = document.getElementById('has_disability')?.value;
        const descEl = document.getElementById('disability_description');
        const desc = descEl?.value.trim() || '';
        if (hasDisability === 'Yes' && desc.length < 5 && descEl) {
            setFieldError(descEl, 'Please enter a short description of your disability (at least 5 characters).');
            descEl.focus();
            return false;
        }
    }

    if (step === 3) {
        const gradIdEl = document.getElementById('graduate_identifier');
        const gradId = gradIdEl?.value.trim() || '';
        if (gradIdEl && !/^[A-Za-z0-9\/\-_]{4,50}$/.test(gradId)) {
            setFieldError(gradIdEl, 'Graduate ID must be 4-50 characters (letters, digits, / or -).');
            gradIdEl.focus();
            return false;
        }

        const cgpaEl = document.getElementById('cgpa');
        const cgpaRaw = cgpaEl?.value.trim() || '';
        const cgpaVal = Number(cgpaRaw);
        if (cgpaEl && (cgpaRaw === '' || Number.isNaN(cgpaVal) || cgpaVal < 0 || cgpaVal > 4)) {
            setFieldError(cgpaEl, 'Cumulative GPA (CGPA) must be between 0.00 and 4.00.');
            cgpaEl.focus();
            return false;
        }
    }

    if (step === 4) {
        const userEl = document.getElementById('username');
        const uname = userEl?.value.trim() || '';
        if (userEl && !/^[a-zA-Z0-9._-]{4,50}$/.test(uname)) {
            setFieldError(userEl, 'Username must be 4-50 characters (letters, numbers, ., _, -).');
            userEl.focus();
            return false;
        }
    }

    return true;
}

function wizardNext(currentStep) {
    if (validateWizardStep(currentStep)) {
        showWizardStep(currentStep + 1);
    }
}

function wizardPrev(currentStep) {
    showWizardStep(currentStep - 1);
}

function formatFileSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
}

function initUploadPreviews() {
    // 3x4 Photo Live Preview + Aspect Ratio Advisory Check
    const photoInput = document.getElementById('alumni_photo');
    const photoPreviewBox = document.getElementById('photoPreviewBox');
    if (photoInput && photoPreviewBox) {
        photoInput.addEventListener('change', function () {
            clearFieldError(photoInput);
            const file = photoInput.files && photoInput.files[0];
            if (!file) {
                photoPreviewBox.innerHTML = '';
                photoPreviewBox.style.display = 'none';
                return;
            }
            const lower = file.name.toLowerCase();
            if (!lower.endsWith('.jpg') && !lower.endsWith('.jpeg') && !lower.endsWith('.png')) {
                setFieldError(photoInput, 'Only JPG or PNG images are accepted.');
                photoPreviewBox.style.display = 'none';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
                const img = new Image();
                img.onload = function () {
                    const ratio = (img.width / img.height).toFixed(2);
                    const is3x4 = img.width >= 180 && img.height >= 240 && ratio >= 0.62 && ratio <= 0.88;
                    const badgeClass = is3x4 ? 'preview-badge-ok' : 'preview-badge-warn';
                    const ratioMsg = is3x4
                        ? '3x4 portrait ratio verified (' + img.width + 'x' + img.height + 'px, ratio ' + ratio + ')'
                        : 'Dimensions ' + img.width + 'x' + img.height + 'px (ratio ' + ratio + ') — standard 3:4 portrait recommended';

                    photoPreviewBox.innerHTML =
                        '<img src="' + ev.target.result + '" alt="Selected 3x4 Photo Preview">' +
                        '<div class="preview-meta">' +
                        '<strong>' + file.name.replace(/</g, '&lt;') + '</strong> (' + formatFileSize(file.size) + ')' +
                        '<span class="' + badgeClass + '">' + ratioMsg + '</span>' +
                        '</div>';
                    photoPreviewBox.style.display = 'flex';
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    // National ID PDF & Clearance Proof Live File Info
    [
        { id: 'national_id_pdf', boxId: 'nidPreviewBox', maxMb: 5, pdfOnly: true },
        { id: 'proof_file', boxId: 'proofPreviewBox', maxMb: 5, pdfOnly: false }
    ].forEach(function (cfg) {
        const input = document.getElementById(cfg.id);
        const box = document.getElementById(cfg.boxId);
        if (!input || !box) return;
        input.addEventListener('change', function () {
            clearFieldError(input);
            const f = input.files && input.files[0];
            if (!f) {
                box.innerHTML = '';
                box.style.display = 'none';
                return;
            }
            const extOk = cfg.pdfOnly
                ? f.name.toLowerCase().endsWith('.pdf')
                : /\.(pdf|jpe?g|png)$/i.test(f.name);
            const sizeOk = f.size <= cfg.maxMb * 1024 * 1024;
            const statusCls = (extOk && sizeOk) ? 'preview-badge-ok' : 'preview-badge-err';
            const statusText = !extOk
                ? 'Unsupported file extension'
                : (!sizeOk ? 'Exceeds ' + cfg.maxMb + ' MB limit' : 'Ready for server & AI reality check');

            box.innerHTML =
                '<div class="preview-meta">' +
                '<strong>' + f.name.replace(/</g, '&lt;') + '</strong> (' + formatFileSize(f.size) + ')' +
                '<span class="' + statusCls + '">' + statusText + '</span>' +
                '</div>';
            box.style.display = 'flex';
        });
    });
}

function initPasswordStrengthMeter() {
    const pwInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm_password');
    const meter = document.getElementById('passwordStrengthBar');
    const meterText = document.getElementById('passwordStrengthText');
    const matchText = document.getElementById('passwordMatchText');

    if (pwInput && meter && meterText) {
        pwInput.addEventListener('input', function () {
            const val = pwInput.value;
            let score = 0;
            if (val.length >= 8) score++;
            if (/[A-Za-z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val) && val.length >= 10) score++;

            const levels = [
                { pct: '0%', cls: '', label: 'Enter at least 8 characters with letters and numbers' },
                { pct: '30%', cls: 'pw-weak', label: 'Weak — add numbers and more length' },
                { pct: '60%', cls: 'pw-fair', label: 'Fair — add numbers or special characters' },
                { pct: '85%', cls: 'pw-good', label: 'Good — meets portal requirements' },
                { pct: '100%', cls: 'pw-strong', label: 'Strong password' }
            ];
            const lvl = val.length === 0 ? levels[0] : levels[Math.min(4, score)];
            meter.style.width = lvl.pct;
            meter.className = 'pw-meter-fill ' + lvl.cls;
            meterText.textContent = lvl.label;
        });
    }

    if (pwInput && confirmInput && matchText) {
        const updateMatch = function () {
            if (!confirmInput.value) {
                matchText.textContent = '';
                return;
            }
            if (pwInput.value === confirmInput.value) {
                matchText.textContent = 'Passwords match';
                matchText.style.color = '#166534';
            } else {
                matchText.textContent = 'Passwords do not match yet';
                matchText.style.color = '#991b1b';
            }
        };
        pwInput.addEventListener('input', updateMatch);
        confirmInput.addEventListener('input', updateMatch);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    toggleDisabilityField();
    initUploadPreviews();
    initPasswordStrengthMeter();

    // Allow clicking earlier completed wizard step headers to review previous entries
    document.querySelectorAll('.wizard-step').forEach(function (ind) {
        ind.addEventListener('click', function () {
            const target = Number(ind.getAttribute('data-step-indicator'));
            const current = Number(
                document.querySelector('.wizard-panel.active')?.getAttribute('data-step-panel') || 1
            );
            if (target < current) {
                showWizardStep(target);
            } else if (target > current) {
                let ok = true;
                for (let s = current; s < target; s++) {
                    if (!validateWizardStep(s)) {
                        showWizardStep(s);
                        ok = false;
                        break;
                    }
                }
                if (ok) showWizardStep(target);
            }
        });
    });

    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.querySelectorAll('input, select, textarea').forEach(function (el) {
            el.addEventListener('input', function () { clearFieldError(el); });
            el.addEventListener('change', function () { clearFieldError(el); });
        });

        registerForm.addEventListener('submit', function (event) {
            for (let s = 1; s <= 4; s++) {
                if (!validateWizardStep(s)) {
                    showWizardStep(s);
                    event.preventDefault();
                    return;
                }
            }

            const passwordEl = document.getElementById('password');
            const confirmEl = document.getElementById('confirm_password');
            const password = passwordEl?.value || '';
            const confirmPassword = confirmEl?.value || '';

            if (password.length < 8 || !/[A-Za-z]/.test(password) || !/[0-9]/.test(password)) {
                event.preventDefault();
                setFieldError(passwordEl, 'Password must be at least 8 characters and include both letters and numbers.');
                passwordEl?.focus();
                return;
            }

            if (password !== confirmPassword) {
                event.preventDefault();
                setFieldError(confirmEl, 'Password and Confirm Password do not match.');
                confirmEl?.focus();
            }
        });
    }

    // Dismiss buttons on flash alerts
    document.querySelectorAll('.alert-dismiss').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const alertBox = btn.closest('.alert');
            if (alertBox) alertBox.remove();
        });
    });

    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (event) {
            const message = el.getAttribute('data-confirm') || 'Are you sure you want to continue?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
});
