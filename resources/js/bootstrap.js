import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * PANSAMANTALANG NAKA-DISABLE ANG REVERB PARA SA RENDER
 * Kung naka-on ito na walang Reverb server, mag-f-freeze ang login.
 */

/*
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});
*/

// Sanctum SPA authentication: preserve session cookies and CSRF protection.
window.axios.defaults.withCredentials = true;
window.axios.defaults.withXSRFToken = true;
