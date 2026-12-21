// Alpine.js is provided by Livewire. Small progressive enhancements only.
document.addEventListener('submit', (e) => {
    const form = e.target;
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
document.querySelectorAll('[data-qr]').forEach((el) => {
    const qr = qrcode(0, 'M');
    qr.addData(el.dataset.qr);
    qr.make();
    el.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 2, scalable: true, alt: el.dataset.qrAlt || 'QR code' });
});
