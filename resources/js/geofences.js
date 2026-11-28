/*
 * GEOFENCES
 *  - initGeofenceMap():    overview map on the Geofences page (all areas of the company)
 *  - initGeofenceEditor(): draw / edit ONE area – a circle (click = centre, then set the radius)
 *                          or a polygon (click the corners; drag them to adjust)
 * The shape is written into hidden form fields (center_lat, center_lng, radius_m, polygon)
 * and checked again on the server.
 */
import L from 'leaflet';

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const DUBAI = [25.2048, 55.2708];

function baseMap(el) {
    const map = L.map(el, { zoomControl: true });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);
    map.setView(DUBAI, 11);   // a starting view is needed before shapes can be drawn
    return map;
}

/** Bounds of a stored geofence, calculated directly (circle.getBounds() only works once it is on a map). */
function boundsOf(g) {
    return g.type === 'circle'
        ? L.latLng(g.center[0], g.center[1]).toBounds(g.radius * 2)
        : L.latLngBounds(g.polygon || []);
}

function boundsOfAll(list) {
    const valid = list.filter((g) => (g.type === 'circle' ? g.center : (g.polygon || []).length));
    if (!valid.length) return null;
    return valid.reduce((b, g) => b.extend(boundsOf(g)), boundsOf(valid[0]));
}

/** A Leaflet layer for a stored geofence {type, center, radius, polygon, color, name, active}. */
export function shapeLayer(g, faded = false) {
    const style = {
        color: g.color || '#2f7bff',
        weight: faded ? 1.5 : 2.5,
        opacity: faded ? 0.6 : 1,
        fillOpacity: faded ? 0.06 : 0.15,
        dashArray: g.active === false ? '6 6' : null,
    };
    const layer = g.type === 'circle'
        ? L.circle(g.center, { ...style, radius: g.radius })
        : L.polygon(g.polygon || [], style);
    layer.bindTooltip(esc(g.name) + (g.active === false ? ' (off)' : ''), { sticky: true });
    return layer;
}

export function initGeofenceMap() {
    const el = document.getElementById('geofence-map');
    if (!el) return;

    const shapes = JSON.parse(el.dataset.shapes || '[]');
    const map = baseMap(el);
    const group = L.featureGroup().addTo(map);
    const byId = {};
    shapes.forEach((g) => {
        byId[g.id] = { layer: shapeLayer(g).addTo(group), bounds: boundsOf(g) };
    });

    const all = boundsOfAll(shapes);
    if (all) map.fitBounds(all.pad(0.15));

    // "Show on map" buttons in the list
    document.querySelectorAll('[data-zoom-geofence]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const item = byId[btn.dataset.zoomGeofence];
            if (!item) return;
            map.fitBounds(item.bounds.pad(0.3));
            item.layer.openTooltip();
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
}

export function initGeofenceEditor() {
    const root = document.getElementById('geofence-editor');
    if (!root) return;

    const $ = (sel) => root.querySelector(sel);
    const form = root.closest('form');
    const field = (name) => form.querySelector(`[name="${name}"]`);

    const map = baseMap($('[data-map]'));
    const others = JSON.parse(root.dataset.others || '[]');
    others.forEach((g) => shapeLayer(g, true).addTo(map));

    const radiusInput = field('radius_m');
    const radiusSlider = $('[data-radius-slider]');
    const colorInput = field('color');
    const help = $('[data-help]');
    const pointsLabel = $('[data-points]');

    let type = form.querySelector('[name="type"]:checked')?.value || 'circle';
    let center = field('center_lat').value && field('center_lng').value
        ? L.latLng(parseFloat(field('center_lat').value), parseFloat(field('center_lng').value))
        : null;
    let corners = [];
    try {
        corners = (JSON.parse(field('polygon').value || '[]') || []).map((p) => L.latLng(p[0], p[1]));
    } catch (e) {
        corners = [];
    }

    let circle = null;
    let centerMarker = null;
    let polygon = null;
    let cornerMarkers = [];

    const color = () => (/^#[0-9a-f]{6}$/i.test(colorInput?.value || '') ? colorInput.value : '#2f7bff');
    const handle = () => L.divIcon({
        className: '',
        html: `<div style="width:14px;height:14px;border-radius:9999px;background:#fff;border:3px solid ${color()};box-shadow:0 1px 3px rgba(0,0,0,.35)"></div>`,
        iconSize: [14, 14],
        iconAnchor: [7, 7],
    });

    function radius() {
        const r = parseInt(radiusInput.value, 10);
        return Number.isFinite(r) && r > 0 ? r : 500;
    }

    function writeFields() {
        field('center_lat').value = type === 'circle' && center ? center.lat.toFixed(7) : '';
        field('center_lng').value = type === 'circle' && center ? center.lng.toFixed(7) : '';
        field('polygon').value = type === 'polygon' && corners.length
            ? JSON.stringify(corners.map((p) => [Number(p.lat.toFixed(7)), Number(p.lng.toFixed(7))]))
            : '';
        if (pointsLabel) pointsLabel.textContent = corners.length;
    }

    function clearLayers() {
        [circle, centerMarker, polygon, ...cornerMarkers].forEach((l) => l && map.removeLayer(l));
        circle = centerMarker = polygon = null;
        cornerMarkers = [];
    }

    function draw() {
        clearLayers();
        const style = { color: color(), weight: 2.5, fillOpacity: 0.15 };

        if (type === 'circle' && center) {
            circle = L.circle(center, { ...style, radius: radius() }).addTo(map);
            centerMarker = L.marker(center, { draggable: true, icon: handle(), title: 'Drag to move' }).addTo(map);
            centerMarker.on('drag', (e) => {
                center = e.target.getLatLng();
                circle.setLatLng(center);
            });
            centerMarker.on('dragend', writeFields);
        }

        if (type === 'polygon' && corners.length) {
            polygon = (corners.length >= 3 ? L.polygon(corners, style) : L.polyline(corners, { ...style, dashArray: '6 6' })).addTo(map);
            cornerMarkers = corners.map((p, i) => {
                const m = L.marker(p, { draggable: true, icon: handle(), title: 'Drag to move, double-click to remove' }).addTo(map);
                m.on('drag', (e) => {
                    corners[i] = e.target.getLatLng();
                    polygon.setLatLngs(corners);
                });
                m.on('dragend', writeFields);
                m.on('dblclick', (e) => {
                    L.DomEvent.stop(e);
                    corners.splice(i, 1);
                    draw();
                    writeFields();
                });
                return m;
            });
        }

        root.querySelectorAll('[data-for]').forEach((el) => {
            el.hidden = el.dataset.for !== type;
        });
        if (help) {
            help.textContent = type === 'circle'
                ? (center ? 'Drag the centre point to move the circle, or click elsewhere on the map. Set the radius below.' : 'Click on the map to place the centre of the circle.')
                : (corners.length < 3 ? `Click on the map to add corners (at least 3). ${corners.length} so far.` : 'Drag a corner to move it, double-click a corner to remove it, or click to add more.');
        }
    }

    map.on('click', (e) => {
        if (type === 'circle') center = e.latlng;
        else corners.push(e.latlng);
        draw();
        writeFields();
    });

    form.querySelectorAll('[name="type"]').forEach((r) => r.addEventListener('change', () => {
        type = r.value;
        draw();
        writeFields();
    }));

    const syncRadius = (value) => {
        radiusInput.value = value;
        if (radiusSlider) radiusSlider.value = Math.min(radiusSlider.max, value);
        if (circle) circle.setRadius(radius());
    };
    radiusInput?.addEventListener('input', () => syncRadius(radiusInput.value));
    radiusSlider?.addEventListener('input', () => syncRadius(radiusSlider.value));
    colorInput?.addEventListener('input', draw);

    $('[data-undo]')?.addEventListener('click', () => {
        corners.pop();
        draw();
        writeFields();
    });
    $('[data-clear]')?.addEventListener('click', () => {
        if (type === 'circle') center = null;
        else corners = [];
        draw();
        writeFields();
    });

    // Starting view: the shape being edited, else the other geofences, else Dubai (set in baseMap)
    draw();
    writeFields();
    const own = type === 'circle' && center
        ? center.toBounds(radius() * 2)
        : (corners.length >= 2 ? L.latLngBounds(corners) : null);
    const othersBounds = boundsOfAll(others);
    if (own) map.fitBounds(own.pad(0.4));
    else if (othersBounds) map.fitBounds(othersBounds.pad(0.2));

    // Simple check before sending, so the user sees the problem at once
    form.addEventListener('submit', (e) => {
        writeFields();
        const missing = type === 'circle' ? !center : corners.length < 3;
        if (missing) {
            e.preventDefault();
            help.textContent = type === 'circle' ? 'Please click on the map to place the circle first.' : 'Please click at least 3 corners on the map first.';
            help.classList.add('text-red-600', 'font-semibold');
        }
    });
}
