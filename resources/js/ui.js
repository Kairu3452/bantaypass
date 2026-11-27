// Small UI helpers. No inline scripts, so the Content-Security-Policy can block them.

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-print]')) {
        window.print();
    }
});

// Live preview for image uploads (the server still re-checks and re-encodes).
document.querySelectorAll('input[type=file][accept^="image"]').forEach((input) => {
    input.addEventListener('change', () => {
        const file = input.files?.[0];
        const preview = document.querySelector(`[data-preview-for="${input.id}"]`);
        const placeholder = document.querySelector(`[data-placeholder-for="${input.id}"]`);
        if (!file || !preview || !file.type.startsWith('image/')) return;
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
        placeholder?.classList.add('hidden');
    });
});
