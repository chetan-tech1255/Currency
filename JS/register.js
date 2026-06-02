// register.js - handles register form enhancements
console.log('register.js loaded');

const form = document.querySelector('.auth-form');
if (form) {
    // Toggle password visibility
    form.addEventListener('click', (evt) => {
        const toggle = evt.target.closest('.toggle-password');
        if (!toggle) return;

        const input = toggle.closest('.field-row')?.querySelector('input');
        if (!input) return;

        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        toggle.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        toggle.textContent = isHidden ? '🙈' : '👁';
    });

    // Show checkmark for filled fields
    form.querySelectorAll('.field-row input').forEach((input) => {
        const row = input.closest('.field-row');
        const update = () => {
            row?.classList.toggle('valid', !!input.value.trim());
        };
        input.addEventListener('input', update);
        update();
    });

    // Basic submit guard
    form.addEventListener('submit', (e) => {
        const required = [...form.querySelectorAll('input[required]')];
        const isEmpty = required.some((input) => !input.value.trim());
        if (isEmpty) {
            e.preventDefault();
            alert('Please fill in all fields');
            return;
        }

        const terms = form.querySelector('input[name="terms"]');
        if (terms && !terms.checked) {
            e.preventDefault();
            alert('Please agree to the Terms & Conditions');
        }
    });
}
