import Alpine from 'alpinejs';
import { bodyAdvice } from './bodyAdvice.js';
import { registerCharts } from './charts.js';
import { registerSessionApp } from './session/sessionApp.js';

window.Alpine = Alpine;
registerSessionApp(Alpine);
registerCharts(Alpine);
Alpine.magic('bmi', () => bodyAdvice);

Alpine.start();

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
}
