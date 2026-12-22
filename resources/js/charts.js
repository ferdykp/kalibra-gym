// Chart.js dimuat malas (hanya di halaman Progres) supaya bundle Sesi Aktif tetap kecil.

const isLight = () => document.documentElement.classList.contains('light');
const colors = {
    get brand() { return isLight() ? '#A57A2E' : '#D2A95A'; },
    get grid() { return isLight() ? 'rgba(0,0,0,.07)' : 'rgba(255,255,255,.06)'; },
    get text() { return isLight() ? '#5E584E' : '#8F897D'; },
    get muted() { return isLight() ? 'rgba(0,0,0,.12)' : 'rgba(255,255,255,.14)'; },
};

async function loadChart() {
    const { Chart } = await import('chart.js/auto');
    Chart.defaults.color = colors.text;
    Chart.defaults.font.family = 'Barlow, system-ui, sans-serif';
    return Chart;
}

const scales = (extra = {}) => ({
    x: { grid: { display: false }, border: { display: false } },
    y: { beginAtZero: true, grid: { color: colors.grid }, border: { display: false }, ticks: { precision: 0 }, ...extra },
});

export function registerCharts(Alpine) {
    Alpine.data('consistencyChart', (weeks, labels) => ({
        async init() {
            const Chart = await loadChart();
            new Chart(this.$refs.canvas, {
                type: 'bar',
                data: {
                    labels: weeks.map((w) => w.label),
                    datasets: [
                        { label: labels.planned, data: weeks.map((w) => w.planned), backgroundColor: colors.muted, borderRadius: 6 },
                        { label: labels.counted, data: weeks.map((w) => w.counted), backgroundColor: colors.brand, borderRadius: 6 },
                    ],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } }, scales: scales({ suggestedMax: 3 }) },
            });
        },
    }));

    Alpine.data('volumeChart', (weeks, label) => ({
        async init() {
            const Chart = await loadChart();
            new Chart(this.$refs.canvas, {
                type: 'bar',
                data: { labels: weeks.map((w) => w.label), datasets: [{ label, data: weeks.map((w) => w.volume), backgroundColor: colors.brand, borderRadius: 6 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: scales() },
            });
        },
    }));

    Alpine.data('lineChart', (labels, values, title, links = []) => ({
        async init() {
            const Chart = await loadChart();
            new Chart(this.$refs.canvas, {
                type: 'line',
                data: { labels, datasets: [{ label: title, data: values, borderColor: colors.brand, backgroundColor: 'rgba(210,169,90,.14)', fill: true, tension: 0.3, pointRadius: 4, pointBackgroundColor: colors.brand }] },
                options: {
                    responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: scales({ beginAtZero: false }),
                    onClick: (_e, els) => { const i = els[0]?.index; if (i !== undefined && links[i]) window.location.assign(links[i]); },
                    onHover: (e, els) => { e.native.target.style.cursor = els.length && links.length ? 'pointer' : 'default'; },
                },
            });
        },
    }));
}
