/*
 * NOTIFICATION BELL (top bar).
 *  - Company users: asks the server every minute for the number of unread alerts and,
 *    when the bell is opened, for the newest alerts (GET /app/data/alerts).
 *  - Super Admin: shows subscriptions that end soon (list comes with the page, no polling).
 * Alerts caused by simulated demo data are labelled "Simulated".
 */
import Alpine from 'alpinejs';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

export function registerAlertsBell() {
    Alpine.data('alertsBell', (cfg = {}) => ({
        open: false,
        unread: cfg.unread || 0,
        items: [],
        loading: false,
        failed: false,

        init() {
            if (cfg.mode === 'company' && cfg.feedUrl) {
                const seconds = Math.max(15, cfg.refresh || 60);
                this.timer = setInterval(() => {
                    if (!document.hidden) this.refresh();
                }, seconds * 1000);
            }
        },

        destroy() {
            clearInterval(this.timer);
        },

        toggle() {
            this.open = !this.open;
            if (this.open && cfg.mode === 'company') this.refresh();
        },

        async refresh() {
            if (!cfg.feedUrl) return;
            this.loading = this.items.length === 0;
            try {
                const res = await fetch(cfg.feedUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                this.unread = data.unread;
                this.items = data.items || [];
                this.failed = false;
            } catch (e) {
                this.failed = true;
            } finally {
                this.loading = false;
            }
        },

        async readAll() {
            if (!cfg.readAllUrl) return;
            try {
                await fetch(cfg.readAllUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    credentials: 'same-origin',
                });
                this.unread = 0;
                this.items = this.items.map((i) => ({ ...i, read: true }));
            } catch (e) {
                /* try again later */
            }
        },

        dotClass(item) {
            if (item.severity === 'critical') return 'bg-red-500';
            if (item.severity === 'warning') return 'bg-amber-500';
            return 'bg-brand-500';
        },
    }));
}
