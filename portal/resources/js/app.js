// Alpine.js is provided by Livewire. Small progressive enhancements only.
document.addEventListener('submit', (e) => {
    const form = e.target;
    // Signing out: forget saved pages so the next person on this device sees nothing personal.
    if (/\/logout$/.test(form.action) && navigator.serviceWorker?.controller) {
        navigator.serviceWorker.controller.postMessage('clear-pages');
    }
    if (form.matches('[data-confirm]') && !window.confirm(form.dataset.confirm)) {
        e.preventDefault();
        return;
    }
    // Prevent double submission and show a loading state.
    form.querySelectorAll('button[type=submit]').forEach((b) => {
        if (b.dataset.noLoading !== undefined) return;
        setTimeout(() => { b.disabled = true; b.setAttribute('aria-busy', 'true'); }, 0);
    });
});

// Two-factor setup: draw the QR code for the otpauth URI (rendered locally, never sent anywhere).
import qrcode from 'qrcode-generator';
import './rich-editor';
document.querySelectorAll('[data-qr]').forEach((el) => {
    const qr = qrcode(0, 'M');
    qr.addData(el.dataset.qr);
    qr.make();
    el.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 2, scalable: true, alt: el.dataset.qrAlt || 'QR code' });
});

// Installable app (PWA): works offline for pages already visited and loads fast on slow networks.
if ('serviceWorker' in navigator && location.protocol === 'https:') {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
let installPrompt = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    installPrompt = e;
    document.querySelectorAll('[data-install-app]').forEach((b) => { b.hidden = false; });
});
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-install-app]');
    if (!btn || !installPrompt) return;
    installPrompt.prompt();
    await installPrompt.userChoice;
    installPrompt = null;
    document.querySelectorAll('[data-install-app]').forEach((b) => { b.hidden = true; });
});
