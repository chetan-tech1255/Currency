(function () {
    const authForms = document.querySelectorAll('[data-auth-form]');

    authForms.forEach((form) => {
        const passwordFields = form.querySelectorAll('[data-password-field]');

        form.addEventListener('click', (event) => {
            const toggle = event.target.closest('[data-password-toggle]');
            if (!toggle) {
                return;
            }

            const targetId = toggle.getAttribute('data-password-toggle');
            const field = targetId ? form.querySelector('[id="' + targetId.replace(/"/g, '\\"') + '"]') : toggle.closest('.field-row')?.querySelector('input');
            if (!field) {
                return;
            }

            const isPassword = field.type === 'password';
            field.type = isPassword ? 'text' : 'password';
            toggle.textContent = isPassword ? 'Hide' : 'Show';
            toggle.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        });

        if (passwordFields.length > 1) {
            const primaryField = passwordFields[0];
            const confirmField = passwordFields[1];

            const syncPasswordMatch = () => {
                const hasValue = confirmField.value.trim().length > 0;
                if (!hasValue) {
                    confirmField.setCustomValidity('');
                    return;
                }

                confirmField.setCustomValidity(primaryField.value === confirmField.value ? '' : 'Passwords do not match.');
            };

            primaryField.addEventListener('input', syncPasswordMatch);
            confirmField.addEventListener('input', syncPasswordMatch);
            syncPasswordMatch();
        }
    });
})();