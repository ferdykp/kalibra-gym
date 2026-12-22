import Alpine from 'alpinejs';
import { bodyAdvice } from './bodyAdvice.js';
import { registerCharts } from './charts.js';
import { registerSessionApp } from './session/sessionApp.js';

window.Alpine = Alpine;
registerSessionApp(Alpine);
registerCharts(Alpine);
Alpine.magic('bmi', () => bodyAdvice);

// Petunjuk pasang aplikasi (PWA). Android/desktop: prompt bawaan; iOS: instruksi "Tambahkan ke Layar Utama".
let installPrompt = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    installPrompt = e;
    window.dispatchEvent(new CustomEvent('kalibra:installable'));
});
Alpine.data('installHint', () => ({
    canPrompt: false,
    ios: /iphone|ipad|ipod/i.test(navigator.userAgent),
    standalone: window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true,
    dismissed: localStorage.getItem('kalibra:install') === 'dismissed',
    init() {
        this.canPrompt = !!installPrompt;
        window.addEventListener('kalibra:installable', () => (this.canPrompt = true));
    },
    get show() { return !this.standalone && !this.dismissed && (this.canPrompt || this.ios); },
    async install() {
        if (!installPrompt) return;
        installPrompt.prompt();
        await installPrompt.userChoice.catch(() => null);
        installPrompt = null;
        this.dismiss();
    },
    dismiss() { this.dismissed = true; localStorage.setItem('kalibra:install', 'dismissed'); },
}));

Alpine.start();

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
}
