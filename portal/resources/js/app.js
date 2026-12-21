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
