// PWA registration + install prompt
const DISMISS_KEY = 'pwa-dismiss-until';
const DISMISS_DAYS = 7;

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((err) => console.warn('SW registration failed:', err));
    });
}

function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
}

function isIos() {
    return /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
}

function dismissedUntil() {
    const ts = parseInt(localStorage.getItem(DISMISS_KEY) || '0', 10);
    return ts > Date.now();
}

function dismissForDays(days) {
    localStorage.setItem(DISMISS_KEY, String(Date.now() + days * 24 * 60 * 60 * 1000));
}

let deferredPrompt = null;
const installBanner = () => document.getElementById('pwa-install-banner');
const iosHint       = () => document.getElementById('pwa-ios-hint');

function showBanner() {
    if (isStandalone()) return;
    if (dismissedUntil()) return;
    installBanner()?.classList.remove('hidden');
}

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    showBanner();
});

document.addEventListener('click', async (event) => {
    if (event.target.closest('#pwa-install-btn')) {
        if (!deferredPrompt) {
            // No native prompt available (iOS, browsers without API) — open the iOS hint instead.
            iosHint()?.classList.remove('hidden');
            installBanner()?.classList.add('hidden');
            return;
        }
        deferredPrompt.prompt();
        await deferredPrompt.userChoice;
        deferredPrompt = null;
        installBanner()?.classList.add('hidden');
    }
    if (event.target.closest('#pwa-dismiss-btn')) {
        dismissForDays(DISMISS_DAYS);
        installBanner()?.classList.add('hidden');
    }
    if (event.target.closest('[data-action="reopen-install"]')) {
        event.preventDefault();
        localStorage.removeItem(DISMISS_KEY);
        if (isStandalone()) { alert('App is already installed.'); return; }
        if (deferredPrompt) {
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
        } else if (isIos()) {
            iosHint()?.classList.remove('hidden');
        } else {
            installBanner()?.classList.remove('hidden');
        }
    }
    if (event.target.closest('[data-action="close-ios-hint"]')) {
        iosHint()?.classList.add('hidden');
    }
});

window.addEventListener('appinstalled', () => {
    installBanner()?.classList.add('hidden');
    iosHint()?.classList.add('hidden');
    localStorage.removeItem(DISMISS_KEY);
    deferredPrompt = null;
});

// On load: if iOS Safari and not standalone, surface the install banner so iOS users see the option.
window.addEventListener('load', () => {
    if (isStandalone()) return;
    if (dismissedUntil()) return;
    if (isIos()) showBanner();
});

// Online / offline indicator
const setNetStatus = () => {
    const dot = document.getElementById('net-status');
    if (!dot) return;
    if (navigator.onLine) {
        dot.classList.remove('bg-red-500');
        dot.classList.add('bg-emerald-500');
        dot.title = 'Online';
    } else {
        dot.classList.remove('bg-emerald-500');
        dot.classList.add('bg-red-500');
        dot.title = 'Offline — changes will sync when reconnected';
    }
};
window.addEventListener('online',  setNetStatus);
window.addEventListener('offline', setNetStatus);
document.addEventListener('DOMContentLoaded', setNetStatus);
