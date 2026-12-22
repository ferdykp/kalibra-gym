import Alpine from 'alpinejs';
import { bodyAdvice } from './bodyAdvice.js';
import { registerCharts } from './charts.js';
import { routineForm } from './routineForm.js';
import { registerSessionApp } from './session/sessionApp.js';

window.Alpine = Alpine;
registerSessionApp(Alpine);
registerCharts(Alpine);
Alpine.magic('bmi', () => bodyAdvice);
Alpine.data('routineForm', routineForm);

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

// Umpan balik pindah halaman: bilah emas di atas + spinner pada tombol kirim.
const navigating = (on) => document.documentElement.classList.toggle('navigating', on);
let navTimer;
// Bila navigasi tidak pernah selesai (diblok/gagal), lepas kunci supaya bisa dicoba lagi tanpa reload.
const resetLoading = () => {
    navigating(false);
    document.querySelectorAll('[data-loading]').forEach((b) => b.removeAttribute('data-loading'));
    document.querySelectorAll('form[data-submitting]').forEach((f) => delete f.dataset.submitting);
};
const startNav = () => { navigating(true); clearTimeout(navTimer); navTimer = setTimeout(resetLoading, 12000); };
document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (a.target || a.hasAttribute('download') || a.origin !== location.origin) return;
    if (a.pathname === location.pathname && a.search === location.search && a.hash) return;
    startNav();
});
// Listener di document berjalan setelah handler Alpine pada form, jadi submit yang dibatalkan (confirm, fetch) terlewati.
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (e.defaultPrevented || form.target) return;
    if (form.dataset.submitting) { e.preventDefault(); return; }
    form.dataset.submitting = '1';
    (e.submitter ?? form.querySelector('button:not([type=button])'))?.setAttribute('data-loading', '');
    startNav();
});
// Kembali lewat bfcache: bersihkan status loading.
window.addEventListener('pageshow', resetLoading);
// Gambar selesai dimuat: hentikan shimmer.
const settle = (img) => img.classList.remove('skeleton');
document.addEventListener('load', (e) => { if (e.target.tagName === 'IMG') settle(e.target); }, true);
document.querySelectorAll('img.skeleton').forEach((img) => img.complete && settle(img));

// Di halaman login/daftar: buang halaman ber-cache milik sesi sebelumnya (token CSRF basi, data pengguna lain).
if ('caches' in window && /^\/(login|register)(\/|$)/.test(location.pathname)) caches.delete('pages').catch(() => {});

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
} else if ('serviceWorker' in navigator) {
    // Mode dev (vite): lepas SW sisa build sebelumnya supaya tidak menyajikan cache/halaman lama.
    navigator.serviceWorker.getRegistrations().then((rs) => rs.forEach((r) => r.unregister()));
}
