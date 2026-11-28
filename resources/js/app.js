/*
 * TrackPro GPS – main JavaScript file (built by Vite into public/build).
 *  - Alpine.js: small interactive bits (collapsible sidebar, menus)
 *  - Lucide:    icons, written in Blade as <i data-lucide="truck"></i>
 *  - Chart.js:  dashboard charts            (see charts.js)
 *  - Leaflet:   the live vehicle map         (see live-map.js), geofences (geofences.js)
 */
import Alpine from 'alpinejs';
import { initIcons } from './icons';
import { initCharts } from './charts';
import { initLiveMap } from './live-map';
import { initLiveTracking } from './live-tracking';
import { initPlayback } from './playback';
import { registerAlertsBell } from './alerts-bell';
import { initGeofenceEditor, initGeofenceMap } from './geofences';
import { initPwa } from './pwa';

// Remembers whether the sidebar is collapsed, even after a page reload.
Alpine.data('layout', () => ({
    collapsed: false,
    mobileOpen: false,
    init() {
        try {
            this.collapsed = localStorage.getItem('tp-sidebar-collapsed') === '1';
        } catch (e) {
            /* storage not available */
        }
        this.$watch('collapsed', (value) => {
            try {
                localStorage.setItem('tp-sidebar-collapsed', value ? '1' : '0');
            } catch (e) {
                /* ignore */
            }
            // Charts and the map need to re-measure after the sidebar width changes
            setTimeout(() => window.dispatchEvent(new Event('resize')), 220);
        });
    },
}));

registerAlertsBell();   // notification bell in the top bar (Phase 6)
initPwa();              // installable app + "Install app" popup

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initIcons();
    initCharts();
    initLiveMap();
    initLiveTracking();
    initPlayback();
    initGeofenceMap();
    initGeofenceEditor();
});
