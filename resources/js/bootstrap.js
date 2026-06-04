import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

window.Pusher = Pusher;

const runtimeReverbConfig = window.Indiecent?.reverb || {};
const reverbKey = runtimeReverbConfig.key || import.meta.env.VITE_REVERB_APP_KEY;
const configuredHost = runtimeReverbConfig.host || import.meta.env.VITE_REVERB_HOST;
const configuredScheme = runtimeReverbConfig.scheme || import.meta.env.VITE_REVERB_SCHEME;

if (reverbKey) {
    const configuredPort = Number(runtimeReverbConfig.port || import.meta.env.VITE_REVERB_PORT || 8080);
    const localHosts = ['127.0.0.1', 'localhost'];
    let scheme = configuredScheme || window.location.protocol.replace(':', '');
    let wsHost = configuredHost || window.location.hostname;

    if (!configuredHost && scheme === 'https' && !localHosts.includes(window.location.hostname)) {
        wsHost = `ws.${window.location.hostname}`;
    }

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
