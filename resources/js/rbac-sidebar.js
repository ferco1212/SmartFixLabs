/**
 * UI helper for persisted theme preferences.
 */
(function () {
    'use strict';

    const safeStorage = {
        getItem: (key) => {
            try { return localStorage.getItem(key); } catch { return null; }
        },
        setItem: (key, value) => {
            try { localStorage.setItem(key, value); } catch { }
        }
    };

    const profileContainer = document.querySelector('.user-profile');
    const savedTheme = safeStorage.getItem('theme') || 'dark';

    if (savedTheme === 'light') {
        document.body.classList.add('light-mode');
    }

    if (profileContainer && !document.getElementById('themeToggleBtn')) {
        const themeBtn = document.createElement('button');
        themeBtn.id = 'themeToggleBtn';
        themeBtn.className = 'btn btn-link text-muted p-0 me-3';
        themeBtn.innerHTML = savedTheme === 'light'
            ? '<i class="fa-solid fa-moon fs-5"></i>'
            : '<i class="fa-solid fa-sun fs-5"></i>';
        themeBtn.title = 'Cambiar tema';

        themeBtn.onclick = function () {
            document.body.classList.toggle('light-mode');
            const isLight = document.body.classList.contains('light-mode');
            safeStorage.setItem('theme', isLight ? 'light' : 'dark');
            themeBtn.innerHTML = isLight
                ? '<i class="fa-solid fa-moon fs-5"></i>'
                : '<i class="fa-solid fa-sun fs-5"></i>';
        };

        profileContainer.insertBefore(themeBtn, profileContainer.firstChild);
    }
})();
