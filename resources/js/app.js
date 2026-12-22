import Alpine from 'alpinejs';
import { registerCharts } from './charts.js';
import { registerSessionApp } from './session/sessionApp.js';

window.Alpine = Alpine;
registerSessionApp(Alpine);
registerCharts(Alpine);

Alpine.start();

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
}
