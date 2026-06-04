import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

window.Pusher = Pusher;

const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;

if (reverbKey) {
    const configuredPort = Number(import.meta.env.VITE_REVERB_PORT || 8080);
    const configuredHost = import.meta.env.VITE_REVERB_HOST || window.location.hostname;
    const localHosts = ['127.0.0.1', 'localhost'];
    let wsHost = configuredHost;
    let scheme = import.meta.env.VITE_REVERB_SCHEME || window.location.protocol.replace(':', '');

    if (localHosts.includes(wsHost) && window.location.hostname.includes('--')) {
        wsHost = window.location.hostname.replace(/^\d+--/, `${configuredPort}--`);
        scheme = window.location.protocol === 'https:' ? 'https' : 'http';
    }

    const forceTLS = scheme === 'https';

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: reverbKey,
        wsHost,
        wsPort: forceTLS ? 443 : configuredPort,
        wssPort: forceTLS ? 443 : configuredPort,
        forceTLS,
        enabledTransports: ['ws', 'wss'],
    });

    window.dispatchEvent(new Event('echo:ready'));
}
