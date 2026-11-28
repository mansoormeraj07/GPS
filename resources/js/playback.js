/*
 * ROUTE PLAYBACK: replays a vehicle's GPS points on the map.
 * Loads the points from .../data/vehicles/{id}/track?from=&to= and animates a marker
 * along them. Times are shown in the company's time zone.
 * Simulated points are clearly labelled as simulated.
 */
import L from 'leaflet';

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

export function initPlayback() {
    const root = document.getElementById('playback');
    if (!root) return;

    const $ = (sel) => root.querySelector(sel);
    const url = root.dataset.url;
    const tz = root.dataset.tz || 'UTC';
    const mapEl = $('[data-map]');

    const map = L.map(mapEl);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);
    map.setView([25.2, 55.3], 10);

    if (!url) return;   // no vehicle chosen yet

    const fmtTime = new Intl.DateTimeFormat('en-GB', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit' });
    const fmtDate = new Intl.DateTimeFormat('en-GB', { timeZone: tz, day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });

    const playBtn = $('[data-play]');
    const slider = $('[data-slider]');
    const speedSel = $('[data-speed]');
    const statusEl = $('[data-status]');
    const tripsEl = $('[data-trips]');

    let points = [];       // [t, lat, lng, kmh, heading, ignition, simulated]
    let marker = null;
    let playing = false;
    let clock = 0;          // current replay time (unix seconds)
    let lastFrame = null;

    const icon = (heading) => L.divIcon({
        className: '',
        html: `<div style="width:34px;height:34px;transform:rotate(${heading || 0}deg)">
                 <svg width="34" height="34" viewBox="0 0 34 34"><circle cx="17" cy="17" r="11" fill="#1d63f0" stroke="#fff" stroke-width="3"/>
                 <path d="M17 9 L22 20 L17 17 L12 20 Z" fill="#fff"/></svg></div>`,
        iconSize: [34, 34],
        iconAnchor: [17, 17],
    });

    function indexAt(t) {
        // last point at or before t (binary search)
        let lo = 0;
        let hi = points.length - 1;
        while (lo < hi) {
            const mid = Math.ceil((lo + hi) / 2);
            if (points[mid][0] <= t) lo = mid; else hi = mid - 1;
        }
        return lo;
    }

    function show(t) {
        const i = indexAt(t);
        const a = points[i];
        const b = points[Math.min(i + 1, points.length - 1)];
        const f = b[0] > a[0] ? Math.min(1, Math.max(0, (t - a[0]) / (b[0] - a[0]))) : 0;
        const lat = a[1] + (b[1] - a[1]) * f;
        const lng = a[2] + (b[2] - a[2]) * f;

        marker.setLatLng([lat, lng]);
        marker.setIcon(icon(a[4]));
        slider.value = String(t);

        const ign = a[5] === null ? 'unknown' : (a[5] ? 'ON' : 'OFF');
        statusEl.innerHTML = `
            <span class="font-semibold text-slate-900">${fmtTime.format(new Date(t * 1000))}</span>
            <span>${a[3]} km/h</span>
            <span>Ignition ${ign}</span>
            <span class="font-mono text-xs">${lat.toFixed(5)}, ${lng.toFixed(5)}</span>
            ${a[6] ? '<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">SIMULATED</span>' : '<span class="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-bold text-green-800">LIVE GPS</span>'}`;
    }

    function frame(ts) {
        if (!playing) return;
        if (lastFrame !== null) {
            clock += ((ts - lastFrame) / 1000) * Number(speedSel.value);
        }
        lastFrame = ts;

        const end = points[points.length - 1][0];
        if (clock >= end) {
            clock = end;
            show(clock);
            setPlaying(false);
            return;
        }
        show(clock);
        if (root.querySelector('[data-follow]')?.checked) map.panTo(marker.getLatLng(), { animate: false });
        requestAnimationFrame(frame);
    }

    function setPlaying(on) {
        playing = on;
        playBtn.textContent = on ? 'Pause' : 'Play';
        playBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
        if (on) {
            if (clock >= points[points.length - 1][0]) clock = points[0][0];
            lastFrame = null;
            requestAnimationFrame(frame);
        }
    }

    function renderTrips(trips) {
        if (!tripsEl) return;
        if (!trips.length) {
            tripsEl.innerHTML = '<li class="px-4 py-6 text-center text-sm text-slate-500">No trips in this period.</li>';
            return;
        }
        tripsEl.innerHTML = trips.map((t, i) => `
          <li>
            <button type="button" data-jump="${t.start_t}" class="w-full px-4 py-3 text-left hover:bg-slate-50">
              <span class="flex justify-between text-sm font-semibold"><span>Trip ${i + 1}</span><span>${t.distance_km} km</span></span>
              <span class="block text-xs text-slate-500">${fmtDate.format(new Date(t.start_t * 1000))} → ${fmtTime.format(new Date(t.end_t * 1000))} · max ${t.max_speed_kmh} km/h</span>
            </button>
          </li>`).join('');
    }

    async function load() {
        statusEl.textContent = 'Loading route…';
        const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!res.ok) {
            const body = await res.json().catch(() => ({}));
            statusEl.textContent = body.message || `Could not load the route (error ${res.status}).`;
            return;
        }
        const data = await res.json();
        points = data.points;

        if (!points.length) {
            statusEl.textContent = 'No GPS points for this vehicle in the chosen period.';
            renderTrips([]);
            return;
        }

        const latlngs = points.map((p) => [p[1], p[2]]);
        const line = L.polyline(latlngs, { color: '#1d63f0', weight: 4, opacity: 0.8 }).addTo(map);
        L.circleMarker(latlngs[0], { radius: 7, color: '#fff', weight: 3, fillColor: '#0ca30c', fillOpacity: 1 }).bindTooltip('Start').addTo(map);
        L.circleMarker(latlngs[latlngs.length - 1], { radius: 7, color: '#fff', weight: 3, fillColor: '#dc2626', fillOpacity: 1 }).bindTooltip('End').addTo(map);
        map.fitBounds(line.getBounds(), { padding: [30, 30] });

        marker = L.marker(latlngs[0], { icon: icon(points[0][4]), zIndexOffset: 1000 }).addTo(map);
        slider.min = String(points[0][0]);
        slider.max = String(points[points.length - 1][0]);
        slider.step = '1';
        slider.disabled = false;
        playBtn.disabled = false;
        clock = points[0][0];
        show(clock);

        const simulated = points.filter((p) => p[6]).length;
        const notice = $('[data-sim-notice]');
        if (notice) {
            notice.hidden = simulated === 0;
            notice.querySelector('[data-sim-text]').textContent = simulated === points.length
                ? 'This route is SIMULATED demo data, not real GPS.'
                : `${simulated} of ${points.length} points in this route are SIMULATED demo data.`;
        }
        $('[data-truncated]')?.toggleAttribute('hidden', !data.truncated);
        renderTrips(data.trips);
    }

    playBtn.addEventListener('click', () => setPlaying(!playing));
    slider.addEventListener('input', () => {
        clock = Number(slider.value);
        show(clock);
    });
    tripsEl?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-jump]');
        if (!btn) return;
        clock = Number(btn.dataset.jump);
        show(clock);
        map.panTo(marker.getLatLng());
    });
    window.addEventListener('resize', () => map.invalidateSize());

    load();
}
