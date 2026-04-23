// Auto-dismiss flash alerts after 4s
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.alert-dismissible').forEach(el => {
        setTimeout(() => {
            try { bootstrap.Alert.getOrCreateInstance(el).close(); } catch (e) {}
        }, 4000);
    });
});

// Confirm delete buttons
document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.matches('form[data-confirm]')) {
        if (!confirm(f.dataset.confirm || 'Are you sure?')) e.preventDefault();
    }
});
