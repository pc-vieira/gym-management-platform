document.addEventListener('DOMContentLoaded', () => {
    const editBtn         = document.getElementById('edit-profile-btn');
    const trainerprofileBtn = document.getElementById('trainer-profile-btn');
    const actionBtns      = document.getElementById('profile-action-btns');
    const cancelBtn       = document.getElementById('cancel-profile-btn');
    const photoForm       = document.getElementById('photo-form');
    const photoInput      = document.getElementById('photo');
    const removeBtn       = document.getElementById('remove-photo-btn');
    const removeInput     = document.getElementById('remove_photo_input');
    const form            = document.getElementById('profile-info-form');
    const previewContainer = document.getElementById('photo-preview-container');
    const passwordSection = document.getElementById('password-section');
    const membershipCard = document.getElementById('membership-card');

    const initialPhotoHTML       = previewContainer.innerHTML;
    const initialRemoveBtnDisabled = removeBtn.disabled;

    const fallbackPlaceholder = `<span class="profile-photo-placeholder" id="photo-preview-placeholder">${previewContainer.dataset.initial}</span>`;

    // ── Repeatable fields (trainer specializations / certifications) ──
    const repeatables     = form.querySelectorAll('.repeatable');
    const repeatSnapshots = new Map();
    repeatables.forEach(r => repeatSnapshots.set(r, r.querySelector('.repeatable-list').innerHTML));

    function setProfileEditing(on) {
        form.classList.toggle('profile-editing', on);
        form.querySelectorAll('.profile-input').forEach(i => { i.disabled = !on; });
        form.querySelectorAll('.repeatable-add, .repeatable-remove')
            .forEach(b => b.classList.toggle('hidden', !on));
        // Swap read-only bullet lists for the input editors (and back).
        form.querySelectorAll('.repeatable').forEach(r => r.classList.toggle('hidden', !on));
        form.querySelectorAll('[data-readonly]').forEach(el => el.classList.toggle('hidden', on));
        form.querySelectorAll('[data-editable]').forEach(el => el.classList.toggle('hidden', !on));
    }

    function addRepeatableRow(rep) {
        const name = rep.dataset.name;
        const row  = document.createElement('div');
        row.className = 'repeatable-row';
        row.innerHTML =
            `<input type="text" name="${name}[]" class="input profile-input" value="">` +
            `<button type="button" class="btn btn-outline btn-sm repeatable-remove" aria-label="Remove">&times;</button>`;
        rep.querySelector('.repeatable-list').appendChild(row);
        row.querySelector('input').focus();
    }

    repeatables.forEach(rep => {
        rep.addEventListener('click', e => {
            if (e.target.closest('.repeatable-add')) {
                addRepeatableRow(rep);
            } else if (e.target.closest('.repeatable-remove')) {
                e.target.closest('.repeatable-row').remove();
            }
        });
    });

    editBtn.addEventListener('click', () => {
        setProfileEditing(true);
        removeInput.disabled = false;
        actionBtns.classList.remove('hidden');
        photoForm.classList.remove('hidden');
        passwordSection.classList.remove('hidden');
        editBtn.classList.add('hidden');
        trainerprofileBtn?.classList.add('hidden');
        document.getElementById('username').focus();
        membershipCard?.classList.add('hidden');
    });

    cancelBtn.addEventListener('click', () => {
        form.reset();
        previewContainer.innerHTML = initialPhotoHTML;
        removeBtn.disabled = initialRemoveBtnDisabled;
        repeatables.forEach(r => { r.querySelector('.repeatable-list').innerHTML = repeatSnapshots.get(r); });
        setProfileEditing(false);
        removeInput.disabled = true;
        actionBtns.classList.add('hidden');
        photoForm.classList.add('hidden');
        passwordSection.classList.add('hidden');
        editBtn.classList.remove('hidden');
        trainerprofileBtn?.classList.remove('hidden');
        membershipCard?.classList.remove('hidden');
    });

    photoInput.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = e => {
                previewContainer.innerHTML = `<img src="${e.target.result}" alt="Profile Photo Preview" id="photo-preview-img">`;
                removeInput.checked = false;
                removeBtn.disabled = false;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    removeBtn.addEventListener('click', () => {
        photoInput.value = '';
        removeInput.checked = true;
        removeBtn.disabled = true;
        previewContainer.innerHTML = fallbackPlaceholder;
    });

    const profileError    = document.getElementById('profile-error');
    const usernameError   = document.getElementById('username-error');
    const emailError      = document.getElementById('email-error');
    const passwordError   = document.getElementById('password-error');
    const currentPassword = document.getElementById('current_password');
    const newPassword     = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');

    const errorEls = { profile: profileError, username: usernameError, email: emailError, password: passwordError };

    function showError(field, msg) {
        const el = errorEls[field] ?? profileError;
        el.textContent = msg;
        el.classList.remove('hidden');
    }

    function clearErrors() {
        Object.values(errorEls).forEach(el => {
            el.textContent = '';
            el.classList.add('hidden');
        });
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        clearErrors();

        const cur  = currentPassword.value;
        const next = newPassword.value;
        const conf = confirmPassword.value;
        const anyFilled = cur !== '' || next !== '' || conf !== '';

        if (anyFilled) {
            if (cur === '' || next === '' || conf === '') {
                showError('password', 'Fill in all three password fields to change your password.');
                return;
            }
            if (cur === next) {
                showError('password', 'New password must be different from the current one.');
                return;
            }
            if (next.length < 8) {
                showError('password', 'New password must be at least 8 characters.');
                return;
            }
            if (next !== conf) {
                showError('password', 'New passwords do not match.');
                return;
            }
        }

        const formData = new FormData(form);
        formData.append('ajax', '1');

        try {
            const r    = await fetch(form.action, { method: 'POST', body: formData });
            const data = await r.json();

            if (!data.success) {
                showError(data.field ?? 'profile', data.message);
                return;
            }

            window.location.href = '/pages/users/profile.php';
        } catch {
            showError('profile', 'Something went wrong. Please try again.');
        }
    });
});
