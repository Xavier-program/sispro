import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

function addPasswordVisibilityControls() {
    document.querySelectorAll('input[type="password"]').forEach((input) => {
        if (input.dataset.passwordToggle === 'true') {
            return;
        }

        input.dataset.passwordToggle = 'true';

        const parent = input.parentElement;

        if (parent && getComputedStyle(parent).position === 'static') {
            parent.style.position = 'relative';
        }

        input.style.paddingRight = '58px';

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'password-toggle-button';
        button.textContent = 'Ver';
        button.setAttribute('aria-label', 'Mostrar contraseña');
        button.setAttribute('aria-controls', input.id || '');
        button.setAttribute('aria-pressed', 'false');

        button.style.position = 'absolute';
        button.style.right = '8px';
        button.style.top = '50%';
        button.style.transform = 'translateY(-50%)';
        button.style.border = '0';
        button.style.background = 'transparent';
        button.style.color = '#2563eb';
        button.style.fontSize = '13px';
        button.style.fontWeight = '700';
        button.style.cursor = 'pointer';
        button.style.zIndex = '2';

        button.addEventListener('click', function () {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            this.textContent = showing ? 'Ver' : 'Ocultar';
            this.setAttribute('aria-label', showing ? 'Mostrar contraseña' : 'Ocultar contraseña');
            this.setAttribute('aria-pressed', showing ? 'false' : 'true');
            input.focus();
        });

        parent?.appendChild(button);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', addPasswordVisibilityControls);
} else {
    addPasswordVisibilityControls();
}
