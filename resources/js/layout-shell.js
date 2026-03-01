(() => {
    const body = document.body;
    if (!body) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const presenceUrl = body.dataset.presenceUrl || '';
    const logoutUrl = body.dataset.logoutUrl || '';
    const loginUrl = body.dataset.loginUrl || '';
    const notificationsReadUrl = body.dataset.notificationsReadUrl || '';
    const userId = body.dataset.userId || '';

    const pingPresence = () => {
        if (!presenceUrl || !csrfToken) {
            return;
        }

        fetch(presenceUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({}),
            credentials: 'same-origin',
            keepalive: true
        }).catch(() => {
            // Presence heartbeat is best-effort.
        });
    };

    const startPresenceHeartbeat = () => {
        pingPresence();

        setInterval(() => {
            if (document.visibilityState === 'visible') {
                pingPresence();
            }
        }, 45000);

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                pingPresence();
            }
        });
    };

    const startInactivityTimer = () => {
        if (!logoutUrl || !loginUrl || !csrfToken) {
            return;
        }

        if (!document.querySelector('form[action$="logout"]') && !document.querySelector('a[href$="logout"]')) {
            return;
        }

        let time;
        const timeoutDuration = 5 * 60 * 1000;

        const logout = async () => {
            try {
                await fetch(logoutUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                });
            } catch (_) {
                // Ignore and continue with redirect fallback.
            }

            window.location.href = loginUrl;
        };

        const resetTimer = () => {
            clearTimeout(time);
            time = setTimeout(logout, timeoutDuration);
        };

        ['mousemove', 'keypress', 'touchstart', 'click', 'scroll'].forEach((eventName) => {
            document.addEventListener(eventName, resetTimer, { passive: true });
        });

        resetTimer();
    };

    const initNotifications = () => {
        const notificationDropdown = document.getElementById('notification-dropdown');
        const notificationList = document.getElementById('notification-list');
        const badge = document.getElementById('notification-badge');

        if (!notificationDropdown || !notificationList || !badge) {
            return;
        }

        const updateBadge = (count) => {
            badge.innerText = String(count);
            badge.classList.toggle('d-none', count <= 0);
        };

        const clearUnreadList = () => {
            notificationList.querySelectorAll('.notification-item').forEach((item) => item.closest('li')?.remove());

            if (!notificationList.querySelector('#notification-empty')) {
                const empty = document.createElement('li');
                empty.className = 'text-center py-2 text-muted small';
                empty.id = 'notification-empty';
                empty.innerText = 'Sin notificaciones nuevas';

                const divider = notificationList.querySelector('hr.dropdown-divider')?.closest('li');
                if (divider) {
                    notificationList.insertBefore(empty, divider);
                } else {
                    notificationList.appendChild(empty);
                }
            }
        };

        notificationDropdown.addEventListener('show.bs.dropdown', async () => {
            const currentCount = parseInt(badge.innerText || '0', 10);
            if (!currentCount || !notificationsReadUrl || !csrfToken) {
                return;
            }

            try {
                await fetch(notificationsReadUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                });
            } catch (_) {
                // Ignore network errors here, this is UI sync only.
            } finally {
                updateBadge(0);
                clearUnreadList();
            }
        });

        const attachEchoNotifications = () => {
            if (!userId || typeof window.Echo === 'undefined' || !window.Echo || window.__smartfixEchoBound) {
                return;
            }

            window.__smartfixEchoBound = true;

            window.Echo.private(`App.Models.User.${userId}`)
                .notification((notification) => {
                    let count = parseInt(badge.innerText || '0', 10);
                    count += 1;
                    updateBadge(count);

                    const noNotif = notificationList.querySelector('#notification-empty');
                    if (noNotif) {
                        noNotif.remove();
                    }

                    const newItem = document.createElement('li');
                    newItem.innerHTML = `
                        <a class="dropdown-item text-theme d-flex align-items-start gap-2 py-2 notification-item" href="#">
                            <i class="fa-solid fa-bell text-warning mt-1"></i>
                            <div>
                                <div class="small fw-bold">${notification.title || 'Nueva notificacion'}</div>
                                <div class="text-xs text-muted">Hace un momento</div>
                            </div>
                        </a>
                    `;

                    const header = notificationList.children[0];
                    header.after(newItem);
                });
        };

        attachEchoNotifications();
        window.addEventListener('echo:ready', attachEchoNotifications);
    };

    document.addEventListener('DOMContentLoaded', () => {
        startPresenceHeartbeat();
        startInactivityTimer();
        initNotifications();
    });
})();
