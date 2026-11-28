/*
 * Dashboard charts (Chart.js).
 * Each chart in Blade is:
 *   <canvas data-chart="daily-distance"></canvas>
 *   <script type="application/json" data-chart-data="daily-distance">[...rows...]</script>
 * The rows come from the controller (sample data now, the database later).
 */
import {
    Chart,
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Filler,
    Tooltip,
    Legend,
} from 'chart.js';

Chart.register(BarController, BarElement, LineController, LineElement, PointElement, CategoryScale, LinearScale, Filler, Tooltip, Legend);

const COLORS = {
    blue: '#1d63f0',
    blueSoft: 'rgba(29, 99, 240, 0.10)',
    moving: '#0ca30c',
    idle: '#e09a00',
    offline: '#a3a9b4',
    grid: '#eef0f4',
    tick: '#64748b',
};

Chart.defaults.font.family = "'Inter', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.font.size = 11;
Chart.defaults.color = COLORS.tick;
Chart.defaults.maintainAspectRatio = false;
Chart.defaults.animation.duration = 500;
Object.assign(Chart.defaults.plugins.tooltip, {
    backgroundColor: '#0a1a3f',
    titleColor: '#ffffff',
    bodyColor: '#dbe7ff',
    padding: 10,
    cornerRadius: 8,
    boxPadding: 4,
    usePointStyle: true,
});

const number = (v) => Number(v).toLocaleString('en-US');

const valueAxis = (extra = {}) => ({
    beginAtZero: true,
    border: { display: false },
    grid: { color: COLORS.grid },
    ticks: { callback: (v) => number(v), maxTicksLimit: 6 },
    ...extra,
});
const categoryAxis = { grid: { display: false }, border: { color: '#cbd5e1' } };

const BUILDERS = {
    // Super Admin: total vehicles over 12 months (line)
    'vehicle-growth': (rows) => ({
        type: 'line',
        data: {
            labels: rows.map((r) => r.month),
            datasets: [{
                label: 'Vehicles',
                data: rows.map((r) => r.vehicles),
                borderColor: COLORS.blue,
                backgroundColor: COLORS.blueSoft,
                fill: true,
                tension: 0.35,
                borderWidth: 2,
                pointRadius: 0,
                pointHoverRadius: 5,
            }],
        },
        options: {
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false } },
            scales: { x: categoryAxis, y: valueAxis({ beginAtZero: false }) },
        },
    }),

    // Super Admin: companies per plan (bars)
    'companies-by-plan': (rows) => ({
        type: 'bar',
        data: {
            labels: rows.map((r) => r.plan),
            datasets: [{ label: 'Companies', data: rows.map((r) => r.companies), backgroundColor: COLORS.blue, borderRadius: 4, maxBarThickness: 40 }],
        },
        options: { plugins: { legend: { display: false } }, scales: { x: categoryAxis, y: valueAxis() } },
    }),

    // Super Admin: GPS devices by status (horizontal bars)
    'device-status': (rows) => ({
        type: 'bar',
        data: {
            labels: rows.map((r) => r.status),
            datasets: [{ label: 'Devices', data: rows.map((r) => r.count), backgroundColor: COLORS.blue, borderRadius: 4, maxBarThickness: 22 }],
        },
        options: {
            indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: { x: valueAxis(), y: { grid: { display: false }, border: { color: '#cbd5e1' } } },
        },
    }),

    // Client: fleet km per day (bars)
    'daily-distance': (rows) => ({
        type: 'bar',
        data: {
            labels: rows.map((r) => r.day),
            datasets: [{ label: 'Distance (km)', data: rows.map((r) => r.km), backgroundColor: COLORS.blue, borderRadius: 4, maxBarThickness: 36 }],
        },
        options: {
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { title: (items) => `${rows[items[0].dataIndex].day}, ${rows[items[0].dataIndex].date}`, label: (c) => ` ${number(c.raw)} km` } },
            },
            scales: { x: categoryAxis, y: valueAxis({ ticks: { callback: (v) => `${number(v)} km`, maxTicksLimit: 6 } }) },
        },
    }),

    // Client: vehicles moving / idle / offline per hour (stacked bars)
    'hourly-activity': (rows) => ({
        type: 'bar',
        data: {
            labels: rows.map((r) => r.hour),
            datasets: [
                { label: 'Moving', data: rows.map((r) => r.moving), backgroundColor: COLORS.moving },
                { label: 'Idle', data: rows.map((r) => r.idle), backgroundColor: COLORS.idle },
                { label: 'Offline', data: rows.map((r) => r.offline), backgroundColor: COLORS.offline, borderRadius: { topLeft: 4, topRight: 4 } },
            ].map((d) => ({ ...d, borderColor: '#ffffff', borderWidth: { top: 1 }, borderSkipped: false, maxBarThickness: 22 })),
        },
        options: {
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top', align: 'end', labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 8, boxHeight: 8, padding: 14 } },
            },
            scales: { x: { ...categoryAxis, stacked: true, ticks: { maxTicksLimit: 12 } }, y: valueAxis({ stacked: true, ticks: { precision: 0 } }) },
        },
    }),
};

export function initCharts() {
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const name = canvas.dataset.chart;
        const source = document.querySelector(`script[data-chart-data="${name}"]`);
        const build = BUILDERS[name];
        if (!source || !build) return;
        new Chart(canvas, build(JSON.parse(source.textContent)));
    });
}
