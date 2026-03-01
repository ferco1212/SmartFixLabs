(() => {
    document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.getElementById('navbarToggle');
        const menu = document.getElementById('navbarNav');

        if (!toggle || !menu) {
            return;
        }

        toggle.addEventListener('click', () => {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            menu.classList.toggle('show');
        });
    });
})();
