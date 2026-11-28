/*
 * Installable app (PWA)
 *  - registers the service worker (/sw.js)
 *  - shows the "Install app" popup (partials/install-app.blade.php) when the browser allows it
 *  - "Install app" item in the user menu (any element with data-install-trigger)
 */
const DISMISS_KEY = 'tp-install-dismissed-at';
const DISMISS_DAYS = 14;

function isInstalled() {
    return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
}

function isIos() {
    const ua = window.navigator.userAgent;
    return /iphone|ipad|ipod/i.test(ua) || (ua.includes('Macintosh') && 'ontouchend' in document);
}

function recentlyDismissed() {
    try {
        const at = Number(localStorage.getItem(DISMISS_KEY) || 0);
        return Date.now() - at < DISMISS_DAYS * 86400000;
    } catch (e) {
        return false;
    }
}

function rememberDismiss() {
    try {
        localStorage.setItem(DISMISS_KEY, String(Date.now()));
    } catch (e) {
        /* storage not available */
    }
}

export function initPwa() {
    if ('serviceWorker' in navigator && window.isSecureContext) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
        });
    }

    const box = document.getElementById('install-app');
    const triggers = document.querySelectorAll('[data-install-trigger]');
    if (isInstalled()) return;

    let deferred = null;
    const show = (force = false) => {
        if (!box || (!force && recentlyDismissed())) return;
        box.hidden = false;
    };
    const hide = () => {
        if (box) box.hidden = true;
    };

    // Chrome, Edge, Samsung Internet, Android: the browser hands us its install prompt
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferred = event;
        triggers.forEach((el) => { el.hidden = false; });
        setTimeout(() => show(), 2500);
    });

    box?.querySelector('[data-install-accept]')?.addEventListener('click', async () => {
        if (!deferred) return;
        deferred.prompt();
        const choice = await deferred.userChoice.catch(() => null);
        deferred = null;
        hide();
        if (choice && choice.outcome !== 'accepted') rememberDismiss();
    });

    box?.querySelector('[data-install-dismiss]')?.addEventListener('click', () => {
        rememberDismiss();
        hide();
    });

    triggers.forEach((el) => el.addEventListener('click', (e) => {
        e.preventDefault();
        if (deferred) {
            box?.querySelector('[data-install-accept]')?.click();
        } else {
            show(true);
        }
    }));

    window.addEventListener('appinstalled', () => {
        hide();
        triggers.forEach((el) => { el.hidden = true; });
    });

    // iPhone / iPad Safari: no install prompt exists, so show how to add it by hand
    if (isIos() && box) {
        box.querySelector('[data-install-text]').hidden = true;
        box.querySelector('[data-install-ios]').hidden = false;
        box.querySelector('[data-install-accept]').hidden = true;
        triggers.forEach((el) => { el.hidden = false; });
        setTimeout(() => show(), 2500);
    }
}
