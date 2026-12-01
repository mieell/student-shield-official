(() => {
    const workspace = document.querySelector('.accounts-workspace');
    if (!workspace) return;
    const rows = [...workspace.querySelectorAll('[data-account]')];
    const inspector = document.getElementById('accountInspector');
    const content = document.getElementById('accountInspectorContent');
    const role = document.getElementById('accountRole');
    const access = document.getElementById('accountAccess');
    const search = document.getElementById('accountSearch');
    const tabs = [...workspace.querySelectorAll('[data-role-filter]')];
    let selected = null;
    let page = 0;
    let matches = rows;
    const pageSize = 10;

    function normalizePhPhone(raw) {
        const clean = String(raw || '').trim().replace(/[\s()\-.\u00A0\u200B-\u200F\u2010-\u2015\u2212]+/g, '');
        if (clean.startsWith('09')) return '+63' + clean.slice(1);
        if (clean.startsWith('639')) return '+' + clean;
        return clean;
    }

    function isValidPhPhone(raw) {
        return /^\+639\d{9}$/.test(normalizePhPhone(raw));
    }

    function isStrongPassword(pw) {
        return pw.length >= 8 && pw.length <= 72
            && /[A-Z]/.test(pw) && /[a-z]/.test(pw)
            && /[0-9]/.test(pw) && /[\W_]/.test(pw);
    }

    workspace.querySelectorAll('.account-fields').forEach(form => {
        const accountRole = form.querySelector('select[name="role"]');
        if (!accountRole) return;
        const isCreateForm = form.dataset.createAccount === '1';
        const errorBox = form.querySelector('.account-form-error');
        const contactFields = [...form.querySelectorAll('[data-account-contact]')];
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.dataset.defaultLabel = submitBtn.textContent;

        function showFormError(message) {
            if (!errorBox) return;
            errorBox.textContent = message || '';
            errorBox.hidden = !message;
        }

        function contactValue(label) {
            const input = label.querySelector('[data-contact-value]');
            if (label.querySelector('[data-contact-removal]')?.value === '1') return '';
            if (isCreateForm) return input.value.trim();
            return input.value.trim() || input.defaultValue.trim();
        }
        function updateContactFields() {
            const contactType = accountRole.value === '0' ? 'student' : 'staff';
            contactFields.forEach(label => {
                label.hidden = label.dataset.accountContact !== contactType;
                label.querySelectorAll('input, button').forEach(control => { control.disabled = label.hidden; });
                const input = label.querySelector('[data-contact-value]');
                input.setCustomValidity('');
                input.required = !label.hidden && input.name === 'email' && (isCreateForm || input.defaultValue === '');
                label.querySelector('[data-contact-status]').hidden = contactValue(label) === '';
            });
            const phone = form.querySelector('[name=parent_phone]');
            const email = form.querySelector(contactType === 'student' ? '[name=parent_email]' : '[name=email]');
            if (contactType === 'student' && !contactValue(phone.closest('[data-account-contact]')) && !contactValue(email.closest('[data-account-contact]'))) {
                phone.setCustomValidity('Enter at least one parent or guardian phone number or email.');
            }
            if (contactType === 'staff' && !contactValue(email.closest('[data-account-contact]'))) {
                email.setCustomValidity('Keep a staff email for OTP verification.');
            }
        }
        contactFields.forEach(label => {
            const input = label.querySelector('[data-contact-value]');
            const removal = label.querySelector('[data-contact-removal]');
            const button = label.querySelector('[data-remove-contact]');
            const removeLabel = button?.textContent;
            const handleContactChange = () => {
                if (removal && input.value.trim()) {
                    removal.value = '0';
                    button.textContent = removeLabel;
                }
                showFormError('');
                updateContactFields();
            };
            input.addEventListener('input', handleContactChange);
            input.addEventListener('change', handleContactChange);
            input.addEventListener('blur', handleContactChange);
            button?.addEventListener('click', () => {
                const removing = removal.value !== '1';
                removal.value = removing ? '1' : '0';
                input.value = removing ? '' : input.defaultValue;
                button.textContent = removing ? 'Keep saved contact' : removeLabel;
                showFormError('');
                updateContactFields();
            });
        });
        const passwordInput = form.querySelector('input[name="passcode"]');
        passwordInput?.addEventListener('input', () => {
            passwordInput.setCustomValidity('');
            showFormError('');
        });
        form.addEventListener('submit', event => {
            if (submitBtn && submitBtn.disabled) {
                event.preventDefault();
                return;
            }
            showFormError('');
            updateContactFields();

            const pw = passwordInput ? passwordInput.value : '';
            if ((isCreateForm || pw !== '') && !isStrongPassword(pw)) {
                event.preventDefault();
                showFormError('Password must be 8–72 characters with at least one uppercase letter, lowercase letter, number, and special character.');
                passwordInput?.focus();
                return;
            }

            const activePhoneInput = form.querySelector(accountRole.value === '0' ? '[name="parent_phone"]' : '[name="phone"]');
            const activePhoneVal = activePhoneInput ? activePhoneInput.value.trim() : '';
            const unchangedStaffPhone = !isCreateForm && accountRole.value !== '0'
                && activePhoneInput && activePhoneVal !== '' && activePhoneVal === activePhoneInput.defaultValue.trim();
            if (activePhoneInput && !activePhoneInput.disabled && activePhoneVal !== '' && !unchangedStaffPhone && !isValidPhPhone(activePhoneVal)) {
                event.preventDefault();
                showFormError('Enter a Philippine mobile number such as 09123456789 or +639123456789, or leave it blank.');
                activePhoneInput.focus();
                return;
            }

            if (!form.reportValidity()) {
                event.preventDefault();
                return;
            }

            if (!isCreateForm) {
                const removals = contactFields.filter(label => !label.hidden && label.querySelector('[data-contact-removal]')?.value === '1')
                    .map(label => `${label.querySelector('[data-contact-label]').textContent} will be removed`);
                const name = form.querySelector('[name=name]')?.value || form.dataset.accountName || 'this account';
                if (removals.length && typeof window.confirm === 'function'
                    && !window.confirm(`Confirm contact removal for ${name}\n\n${removals.join('\n')}\n\nSave these changes?`)) {
                    event.preventDefault();
                    return;
                }
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving...';
            }
        });
        accountRole.addEventListener('change', () => {
            showFormError('');
            updateContactFields();
        });
        updateContactFields();
    });

    workspace.querySelectorAll('.account-access, .account-unlock').forEach(form => {
        const btn = form.querySelector('button[type="submit"]');
        if (btn) btn.dataset.defaultLabel = btn.textContent;
        form.addEventListener('submit', event => {
            if (!btn) return;
            if (btn.disabled) {
                event.preventDefault();
                return;
            }
            btn.disabled = true;
            btn.textContent = 'Updating...';
        });
    });

    window.addEventListener('pageshow', () => {
        workspace.querySelectorAll('.account-fields button[type="submit"], .account-access button[type="submit"], .account-unlock button[type="submit"]').forEach(btn => {
            btn.disabled = false;
            if (btn.dataset.defaultLabel) btn.textContent = btn.dataset.defaultLabel;
        });
    });

    function closeInspector(returnFocus = false) {
        if (!selected) return;
        const button = selected.querySelector('.account-inspect-button');
        // Move the original forms back, retaining their CSRF tokens and edits.
        [...content.children].forEach(detail => {
            detail.open = false;
            selected.querySelector('.directory-actions').append(detail);
        });
        selected.classList.remove('is-selected');
        button.setAttribute('aria-expanded', 'false');
        selected = null;
        inspector.hidden = true;
        workspace.classList.remove('has-account-selection');
        if (returnFocus) button.focus();
    }

    function openInspector(row, focus = true) {
        closeInspector();
        selected = row;
        row.classList.add('is-selected');
        row.querySelector('.account-inspect-button').setAttribute('aria-expanded', 'true');
        const identity = document.getElementById('accountInspectorIdentity');
        identity.replaceChildren(row.querySelector('.directory-identity').cloneNode(true), row.querySelector('.directory-role').cloneNode(true), row.querySelector('.directory-status').cloneNode(true));
        identity.querySelectorAll('[role="cell"]').forEach(cell => cell.removeAttribute('role'));
        const profile = row.querySelector('.basic-student-profile');
        const editor = row.querySelector('.account-access-editor');
        [profile, editor].filter(Boolean).forEach(detail => {
            detail.open = true;
            content.append(detail);
        });
        inspector.hidden = false;
        workspace.classList.add('has-account-selection');
        if (focus) {
            document.getElementById('closeAccountInspector').focus({preventScroll: true});
            inspector.scrollIntoView({block: 'nearest', behavior: 'auto'});
        }
    }

    function render() {
        rows.forEach(row => { row.hidden = true; });
        const visible = matches.slice(page * pageSize, (page + 1) * pageSize);
        visible.forEach(row => { row.hidden = false; });
        if (selected && !visible.includes(selected)) closeInspector();
        document.getElementById('accountResultCount').textContent = matches.length + (matches.length === 1 ? ' account' : ' accounts');
        document.getElementById('noAccountsFound').classList.toggle('hidden', matches.length > 0);
        document.getElementById('accountPageLabel').textContent = matches.length ? `Showing ${page * pageSize + 1}–${Math.min((page + 1) * pageSize, matches.length)} of ${matches.length}` : 'No matching accounts';
        document.getElementById('accountPrevious').disabled = page === 0;
        document.getElementById('accountNext').disabled = (page + 1) * pageSize >= matches.length;
        tabs.forEach(tab => tab.setAttribute('aria-pressed', String(tab.dataset.roleFilter === role.value)));
    }

    function filterAccounts() {
        const query = search.value.toLowerCase().trim();
        matches = rows.filter(row => (!query || row.dataset.account.includes(query)) && (role.value === '' || row.dataset.role === role.value) && (access.value === '' || row.dataset.disabled === access.value));
        page = 0;
        render();
    }
    workspace.classList.add('directory-enhanced');
    workspace.querySelector('.account-role-tabs').hidden = false;
    workspace.querySelector('.directory-pagination').hidden = false;
    rows.forEach(row => {
        const button = row.querySelector('.account-inspect-button');
        button.hidden = false;
        button.addEventListener('click', () => openInspector(row));
    });
    tabs.forEach(tab => tab.addEventListener('click', () => { role.value = tab.dataset.roleFilter; filterAccounts(); }));
    search.addEventListener('input', filterAccounts);
    [role, access].forEach(select => select.addEventListener('change', filterAccounts));
    document.getElementById('accountPrevious').addEventListener('click', () => { page--; render(); });
    document.getElementById('accountNext').addEventListener('click', () => { page++; render(); });
    document.getElementById('closeAccountInspector').addEventListener('click', () => closeInspector(true));
    inspector.addEventListener('keydown', event => { if (event.key === 'Escape') closeInspector(true); });
    render();
})();
