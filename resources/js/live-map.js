/*
 * Live vehicle map on the company dashboard (Leaflet + OpenStreetMap).
 * Shows the REAL newest position of each vehicle and refreshes every 30 seconds
 * from the same address as the Live Tracking page (/app/data/live).
 * Simulated demo data is always labelled "SIMULATED DATA" – never shown as real.
 */
import L from 'leaflet';

const STATUS = {
    moving: { label: 'Moving', color: '#0ca30c' },
    idle: { label: 'Idle', color: '#e09a00' },
    offline: { label: 'Offline', color: '#8f96a3' },
};
const DUBAI = [25.2048, 55.2708];
const REFRESH_MS = 30000;

const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

function icon(v) {
    const ring = v.source === 'simulated' ? 'outline:2px dashed #b45309;outline-offset:2px;' : '';
    return L.divIcon({
        className: '',
        html: `<div class="vehicle-dot" style="background:${(STATUS[v.status] || STATUS.offline).color};${ring}"></div>`,
        iconSize: [16, 16],
        iconAnchor: [8, 8],
        popupAnchor: [0, -8],
    });
}

function popupHtml(v) {
    const label = v.source === 'simulated'
        ? '<div style="margin-top:6px;font-size:10px;font-weight:700;color:#b45309;letter-spacing:.04em">SIMULATED DATA</div>'
        : (v.source === 'device' ? '<div style="margin-top:6px;font-size:10px;font-weight:700;color:#15803d;letter-spacing:.04em">LIVE GPS</div>' : '');
    return `
      <div style="min-width:200px;font-size:12px;line-height:1.6">
        <div style="font-size:14px;font-weight:700">${escapeHtml(v.registration)}</div>
        <div style="color:#64748b;margin-bottom:4px">${escapeHtml(v.model)} · ${escapeHtml(v.driver)}</div>
        <div><b>Status:</b> ${(STATUS[v.status] || STATUS.offline).label}</div>
        <div><b>Speed:</b> ${Math.round(v.speed || 0)} km/h</div>
        <div><b>Ignition:</b> ${v.ignition ? 'ON' : 'OFF'}</div>
        <div><b>Position:</b> ${Number(v.lat).toFixed(5)}, ${Number(v.lng).toFixed(5)}</div>
        <div><b>Last update:</b> ${escapeHtml(v.last_update_human)}</div>
        ${label}
      </div>`;
}

function agoText(ts) {
    if (!ts) return 'never';
    const s = Math.max(0, Math.round(Date.now() / 1000 - ts));
    if (s < 60) return `${s} seconds ago`;
    const m = Math.round(s / 60);
    if (m < 60) return `${m} minutes ago`;
    const h = Math.round(m / 60);
    return h < 48 ? `${h} hours ago` : `${Math.round(h / 24)} days ago`;
}

export function initLiveMap() {
    const el = document.getElementById('live-map');
    const source = document.querySelector('script[data-map-data="live-map"]');
    if (!el || !source) return;

    const vehicles = JSON.parse(source.textContent);
    const refreshUrl = source.dataset.refreshUrl;
    const map = L.map(el, { scrollWheelZoom: false, zoomControl: true });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    let filter = 'all';
    const markers = new Map();

    const show = (entry) => {
        const visible = filter === 'all' || entry.v.status === filter;
        if (visible && !map.hasLayer(entry.marker)) entry.marker.addTo(map);
        if (!visible && map.hasLayer(entry.marker)) entry.marker.remove();
    };

    const upsert = (v) => {
        const entry = markers.get(v.id);
        if (entry) {
            entry.v = v;
            entry.marker.setLatLng([v.lat, v.lng]).setIcon(icon(v)).setPopupContent(popupHtml(v));
            show(entry);
            return;
        }
        const marker = L.marker([v.lat, v.lng], { icon: icon(v), title: v.registration }).bindPopup(popupHtml(v));
        const created = { marker, v };
        markers.set(v.id, created);
        show(created);
    };

    vehicles.forEach(upsert);
    if (vehicles.length) {
        map.fitBounds(L.latLngBounds(vehicles.map((v) => [v.lat, v.lng])), { padding: [30, 30], maxZoom: 15 });
    } else {
        map.setView(DUBAI, 10);
    }

    // Status filter buttons: <button data-map-filter="moving">
    const buttons = document.querySelectorAll('[data-map-filter]');
    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            filter = btn.dataset.mapFilter;
            buttons.forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
            markers.forEach(show);
        });
    });

    // Refresh real positions (same data as Live Tracking). Paused while the tab is hidden.
    if (refreshUrl) {
        setInterval(async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(refreshUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!res.ok) return;
                const data = await res.json();
                (data.vehicles || []).forEach((r) => {
                    if (r.lat === null || r.lng === null) return;
                    const old = markers.get(r.id)?.v;
                    upsert({
                        id: r.id,
                        registration: r.registration_no,
                        model: old?.model ?? (r.name || ''),
                        driver: r.driver || '—',
                        status: r.status,
                        speed: r.speed_kmh ?? 0,
                        heading: r.heading ?? 0,
                        ignition: r.ignition,
                        lat: Number(r.lat),
                        lng: Number(r.lng),
                        source: r.source,
                        last_update_human: agoText(r.recorded_ts),
                    });
                });
            } catch (e) {
                /* keep the last positions; try again next time */
            }
        }, REFRESH_MS);
    }

    // Re-measure when the sidebar collapses / the window resizes
    window.addEventListener('resize', () => map.invalidateSize());
}
