function safeJsonParse(value, fallback) {
    if (!value) return fallback;
    try {
        return JSON.parse(value);
    } catch {
        return fallback;
    }
}

function showToast(toastElement, messageElement, message, durationMs = 3000) {
    if (!toastElement || !messageElement || !message) return;

    messageElement.textContent = message;
    toastElement.classList.remove('hidden');

    window.setTimeout(() => {
        toastElement.classList.add('hidden');
    }, durationMs);
}

function setupLoginPage() {
    const elements = {
        togglePassword: document.getElementById('togglePassword'),
        passwordInput: document.getElementById('password'),
        passwordIcon: document.getElementById('passwordIcon'),
        loginForm: document.getElementById('loginForm'),
        submitBtn: document.getElementById('loginSubmitBtn'),
        errorToast: document.getElementById('errorToast'),
        errorMessage: document.getElementById('errorMessage'),
        successToast: document.getElementById('successToast'),
        successMessage: document.getElementById('successMessage'),
        messages: document.getElementById('loginMessages'),
    };

    // Toggle password visibility
    if (elements.togglePassword && elements.passwordInput && elements.passwordIcon) {
        elements.togglePassword.addEventListener('click', () => {
            const isPassword = elements.passwordInput.type === 'password';
            elements.passwordInput.type = isPassword ? 'text' : 'password';

            elements.passwordIcon.classList.toggle('fa-eye', !isPassword);
            elements.passwordIcon.classList.toggle('fa-eye-slash', isPassword);
        });
    }

    // Prevent double submit + show loading state (no auto-reset timeout)
    if (elements.loginForm) {
        elements.loginForm.addEventListener('submit', () => {
            elements.errorToast?.classList.add('hidden');

            const btn = elements.submitBtn ?? elements.loginForm.querySelector('button[type="submit"]');
            if (!btn) return;

            btn.dataset.originalHtml = btn.dataset.originalHtml ?? btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-3"></i>กำลังเข้าสู่ระบบ...';
            btn.setAttribute('aria-busy', 'true');
            btn.disabled = true;
        });
    }

    // Restore submit button when navigating back (bfcache)
    window.addEventListener('pageshow', () => {
        const btn = elements.submitBtn;
        if (!btn) return;
        if (btn.dataset.originalHtml) btn.innerHTML = btn.dataset.originalHtml;
        btn.removeAttribute('aria-busy');
        btn.disabled = false;
    });

    // Session / validation messages (rendered by Blade into data-* attrs)
    if (elements.messages) {
        const success = elements.messages.dataset.success || '';
        const error = elements.messages.dataset.error || '';
        const errors = safeJsonParse(elements.messages.dataset.errors, []);

        if (success) showToast(elements.successToast, elements.successMessage, success, 3000);
        if (error) showToast(elements.errorToast, elements.errorMessage, error, 5000);
        if (Array.isArray(errors)) {
            errors.forEach((msg) => showToast(elements.errorToast, elements.errorMessage, msg, 5000));
        }
    }

    // Subtle input focus effect (avoid layout shifts as much as possible)
    const inputs = document.querySelectorAll('input[type="text"], input[type="password"]');
    inputs.forEach((input) => {
        input.addEventListener(
            'focus',
            function () {
                if (this.parentElement) this.parentElement.style.transform = 'scale(1.02)';
            },
            { passive: true },
        );
        input.addEventListener(
            'blur',
            function () {
                if (this.parentElement) this.parentElement.style.transform = 'scale(1)';
            },
            { passive: true },
        );
    });
}

// app.js loads this module via dynamic import(); DOMContentLoaded may have already fired.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupLoginPage);
} else {
    setupLoginPage();
}

