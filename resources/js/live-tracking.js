/*
 * LIVE TRACKING MAP (company users and Super Admin).
 *
 * Real-time mechanism: POLLING. Every few seconds the page asks the server
 * for the newest position of every vehicle (GET .../data/live) and moves the
 * markers. This works on cPanel shared hosting. If TrackPro later moves to a
 * VPS, only fetchLive() needs to change to receive WebSocket pushes instead.
 *
 * Simulated data is ALWAYS labelled "Simulated" – never "Live GPS".
 */
import L from 'leaflet';

const STATUS = {
    moving: { label: 'Moving', color: '#0ca30c' },
    idle: { label: 'Idle', color: '#e09a00' },
    offline: { label: 'Offline', color: '#8f96a3' },
};

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

export function ago(ts, nowTs) {
    if (!ts) return 'never';
    const s = Math.max(0, Math.round(nowTs - ts));
    if (s < 60) return `${s} s ago`;
    const m = Math.round(s / 60);
    if (m < 60) return `${m} min ago`;
    const h = Math.floor(m / 60);
    if (h < 24) return `${h} h ${m % 60} min ago`;
    return `${Math.floor(h / 24)} d ago`;
}

function markerIcon(v) {
    const color = STATUS[v.status].color;
    const arrow = v.status === 'moving' && v.heading !== null
        ? `<svg width="30" height="30" viewBox="0 0 30 30" style="position:absolute;inset:0;transform:rotate(${v.heading}deg)"><path d="M15 2 L21 12 L15 9 L9 12 Z" fill="${color}" stroke="#fff" stroke-width="1.5"/></svg>`
        : '';
    const ring = v.source === 'simulated' ? 'border-style:dashed;' : '';
    return L.divIcon({
        className: '',
        html: `<div style="position:relative;width:30px;height:30px">${arrow}
                 <div style="position:absolute;left:8px;top:8px;width:14px;height:14px;border-radius:9999px;background:${color};border:3px solid #fff;${ring}box-shadow:0 1px 4px rgba(15,23,42,.45)"></div>
               </div>`,
        iconSize: [30, 30],
        iconAnchor: [15, 15],
        popupAnchor: [0, -12],
        tooltipAnchor: [12, 0],
    });
}

function sourceBadge(source) {
    if (source === 'simulated') {
        return '<span style="display:inline-block;border-radius:9999px;background:#fef3c7;color:#92400e;font-size:10px;font-weight:700;padding:1px 8px;letter-spacing:.04em">SIMULATED DATA</span>';
    }
    if (source === 'device') {
        return '<span style="display:inline-block;border-radius:9999px;background:#dcfce7;color:#166534;font-size:10px;font-weight:700;padding:1px 8px;letter-spacing:.04em">LIVE GPS</span>';
    }
    return '';
}

export function initLiveTracking() {
    const root = document.getElementById('live-tracking');
    if (!root) return;

    const dataUrl = root.dataset.url;
    const refreshMs = Math.max(5, Number(root.dataset.refresh || 10)) * 1000;
    const isAdmin = root.dataset.admin === '1';
    const tripsUrl = root.dataset.tripsUrl || '';
    const playbackUrl = root.dataset.playbackUrl || '';

    const $ = (sel) => root.querySelector(sel);
    const listEl = $('[data-list]');
    const searchEl = $('[data-search]');
    const companyEl = $('[data-company]');
    const updatedEl = $('[data-updated]');
    const errorEl = $('[data-error]');
    const simNoticeEl = $('[data-sim-notice]');

    const map = L.map($('[data-map]'), { zoomControl: true, preferCanvas: false });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);
    map.setView([25.2, 55.3], 10);

    const markers = new Map();   // vehicle id → Leaflet marker
    let vehicles = [];
    let serverOffset = 0;        // server time minus browser time, for "x min ago"
    let filter = 'all';
    let fittedOnce = false;
    let lastSuccess = null;
    let timer = null;

    const nowTs = () => Date.now() / 1000 + serverOffset;

    const matches = (v) => {
        if (filter !== 'all' && v.status !== filter) return false;
        const q = (searchEl?.value || '').trim().toLowerCase();
        if (!q) return true;
        return [v.registration_no, v.name, v.driver, v.company, v.device_imei].some((x) => (x || '').toLowerCase().includes(q));
    };

    function popupHtml(v) {
        const ign = v.ignition === null ? 'Unknown' : (v.ignition ? '<b style="color:#15803d">ON</b>' : '<b style="color:#64748b">OFF</b>');
        const when = v.recorded_ts ? new Date(v.recorded_ts * 1000).toLocaleString('en-GB') : '—';
        const links = !isAdmin ? `
            <div style="margin-top:8px;display:flex;gap:10px;font-weight:600">
              <a href="${tripsUrl}?vehicle=${encodeURIComponent(v.id)}">Trip history</a>
              <a href="${playbackUrl}?vehicle=${encodeURIComponent(v.id)}">Route playback</a>
            </div>` : '';
        return `
          <div style="min-width:220px;font-size:12px;line-height:1.65">
            <div style="display:flex;justify-content:space-between;gap:8px;align-items:center">
              <span style="font-size:15px;font-weight:700">${esc(v.registration_no)}</span>${sourceBadge(v.source)}
            </div>
            <div style="color:#64748b;margin-bottom:4px">${esc(v.name || '')}${v.driver ? ' · ' + esc(v.driver) : ''}${v.company ? '<br>' + esc(v.company) : ''}</div>
            <div><b>Status:</b> <span style="color:${STATUS[v.status].color};font-weight:700">${STATUS[v.status].label}</span></div>
            <div><b>Speed:</b> ${v.speed_kmh ?? 0} km/h</div>
            <div><b>Ignition:</b> ${ign}</div>
            <div><b>Position:</b> ${v.lat !== null ? `${v.lat.toFixed(5)}, ${v.lng.toFixed(5)}` : '—'}</div>
            <div><b>Last GPS update:</b> ${ago(v.recorded_ts, nowTs())}<br><span style="color:#94a3b8">${when}</span></div>
            ${v.device_imei ? `<div style="color:#94a3b8">IMEI ${esc(v.device_imei)}</div>` : ''}
            ${links}
          </div>`;
    }

    function renderMarkers() {
        const seen = new Set();
        vehicles.forEach((v) => {
            if (v.lat === null || v.lng === null) return;
            seen.add(v.id);
            let m = markers.get(v.id);
            if (!m) {
                m = L.marker([v.lat, v.lng], { icon: markerIcon(v), title: v.registration_no });
                m.bindPopup('', { maxWidth: 300 });
                m.bindTooltip(esc(v.registration_no), { permanent: vehicles.length <= 60, direction: 'right', className: 'plate-label', offset: [6, 0] });
                m.on('popupopen', () => m.setPopupContent(popupHtml(m._vehicle)));
                markers.set(v.id, m);
            } else {
                m.setLatLng([v.lat, v.lng]);
                m.setIcon(markerIcon(v));
            }
            m._vehicle = v;
            if (m.isPopupOpen()) m.setPopupContent(popupHtml(v));

            const show = matches(v);
            if (show && !map.hasLayer(m)) m.addTo(map);
            if (!show && map.hasLayer(m)) m.remove();
        });
        // Vehicles that disappeared (deleted, or filtered out by company)
        markers.forEach((m, id) => {
            if (!seen.has(id)) {
                m.remove();
                markers.delete(id);
            }
        });
    }

    function renderList() {
        const rows = vehicles.filter(matches);
        if (!rows.length) {
            listEl.innerHTML = '<li class="px-4 py-8 text-center text-sm text-slate-500">No vehicles match.</li>';
            return;
        }
        listEl.innerHTML = rows.map((v) => `
          <li>
            <button type="button" data-vehicle="${esc(v.id)}" class="flex w-full items-start gap-3 px-4 py-3 text-left hover:bg-slate-50 focus:bg-brand-50 focus:outline-none">
              <span class="mt-1.5 size-2.5 shrink-0 rounded-full" style="background:${STATUS[v.status].color}"></span>
              <span class="min-w-0 flex-1">
                <span class="flex items-center justify-between gap-2">
                  <span class="truncate text-sm font-semibold text-slate-900">${esc(v.registration_no)}</span>
                  <span class="shrink-0 text-xs font-semibold tabular-nums text-slate-700">${v.lat !== null ? (v.speed_kmh ?? 0) + ' km/h' : ''}</span>
                </span>
                <span class="block truncate text-xs text-slate-500">${esc(v.driver || v.name || '')}${v.company ? ' · ' + esc(v.company) : ''}</span>
                <span class="mt-0.5 flex items-center gap-2 text-[11px] text-slate-400">
                  ${v.lat !== null ? `${STATUS[v.status].label} · ${ago(v.recorded_ts, nowTs())}` : (v.has_device ? 'No GPS data yet' : 'No GPS device')}
                  ${v.source === 'simulated' ? '<span class="rounded bg-amber-100 px-1 font-bold text-amber-800">SIM</span>' : ''}
                </span>
              </span>
            </button>
          </li>`).join('');
    }

    function renderCounts(counts) {
        ['all', 'moving', 'idle', 'offline'].forEach((k) => {
            const el = root.querySelector(`[data-count="${k}"]`);
            if (el) el.textContent = k === 'all' ? counts.total : counts[k];
        });
        if (simNoticeEl) {
            simNoticeEl.hidden = !counts.simulated;
            const n = simNoticeEl.querySelector('[data-sim-count]');
            if (n) n.textContent = counts.simulated;
        }
    }

    function fitAll() {
        const pts = vehicles.filter((v) => v.lat !== null && matches(v)).map((v) => [v.lat, v.lng]);
        if (pts.length) map.fitBounds(L.latLngBounds(pts), { padding: [40, 40], maxZoom: 15 });
    }

    async function fetchLive() {
        const url = new URL(dataUrl, window.location.origin);
        if (companyEl?.value) url.searchParams.set('company', companyEl.value);

        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (res.status === 401 || res.status === 419) {
                window.location.reload();   // session ended: go to the login page
                return;
            }
            if (!res.ok) throw new Error(`Server answered ${res.status}`);
            const data = await res.json();

            serverOffset = data.server_ts - Date.now() / 1000;
            vehicles = data.vehicles;
            renderMarkers();
            renderList();
            renderCounts(data.counts);
            if (!fittedOnce) {
                fitAll();
                fittedOnce = true;
            }
            lastSuccess = Date.now();
            errorEl.hidden = true;
        } catch (e) {
            errorEl.hidden = false;
            errorEl.querySelector('[data-error-text]').textContent = `Could not refresh (${e.message}). Retrying…`;
        }
    }

    function schedule() {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            if (!document.hidden) await fetchLive();   // pause while the browser tab is hidden
            schedule();
        }, refreshMs);
    }

    // "Updated 4 s ago" ticker
    setInterval(() => {
        if (updatedEl) updatedEl.textContent = lastSuccess ? `Updated ${Math.round((Date.now() - lastSuccess) / 1000)} s ago` : 'Loading…';
    }, 1000);

    // Events
    searchEl?.addEventListener('input', () => {
        renderMarkers();
        renderList();
    });
    companyEl?.addEventListener('change', async () => {
        fittedOnce = false;
        await fetchLive();
    });
    root.querySelectorAll('[data-filter]').forEach((btn) => {
        btn.addEventListener('click', () => {
            filter = btn.dataset.filter;
            root.querySelectorAll('[data-filter]').forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
            renderMarkers();
            renderList();
        });
    });
    $('[data-fit]')?.addEventListener('click', fitAll);
    $('[data-refresh-now]')?.addEventListener('click', fetchLive);
    listEl.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-vehicle]');
        if (!btn) return;
        const m = markers.get(btn.dataset.vehicle);
        if (m) {
            if (!map.hasLayer(m)) m.addTo(map);
            map.flyTo(m.getLatLng(), Math.max(map.getZoom(), 15), { duration: 0.6 });
            m.openPopup();
        }
    });
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) fetchLive();
    });
    window.addEventListener('resize', () => map.invalidateSize());

    fetchLive().then(schedule);
}
