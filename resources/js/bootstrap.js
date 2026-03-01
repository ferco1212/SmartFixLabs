import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to easily build robust real-time web applications.
 */
const pusherKey = import.meta.env.VITE_PUSHER_APP_KEY;

if (pusherKey) {
    Promise.all([
        import('laravel-echo'),
        import('pusher-js'),
    ])
        .then(([echoModule, pusherModule]) => {
            const Echo = echoModule.default;
            const Pusher = pusherModule.default;

            window.Pusher = Pusher;
            window.Echo = new Echo({
                broadcaster: 'pusher',
                key: pusherKey,
                cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'mt1',
                wsHost: import.meta.env.VITE_PUSHER_HOST
                    ? import.meta.env.VITE_PUSHER_HOST
                    : `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusher.com`,
                wsPort: import.meta.env.VITE_PUSHER_PORT ?? 80,
                wssPort: import.meta.env.VITE_PUSHER_PORT ?? 443,
                forceTLS: (import.meta.env.VITE_PUSHER_SCHEME ?? 'https') === 'https',
                enabledTransports: ['ws', 'wss'],
            });

            window.dispatchEvent(new CustomEvent('echo:ready'));
        })
        .catch(() => {
            // Real-time notifications are optional in local/low-connectivity setups.
        });
}
