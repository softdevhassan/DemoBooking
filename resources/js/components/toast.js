export function registerToast() {
    window.notify = function (type = 'info', message = '', title = '') {
        window.dispatchEvent(new CustomEvent('app-notify', {
            detail: { type, message, title },
        }));
    };

    window.Alpine.data('toastManager', (initialFlashes = []) => ({
        toasts: [],
        nextId: 1,
        init() {
            if (Array.isArray(initialFlashes)) {
                initialFlashes.forEach((f) => this.push(f));
            }
        },
        push(detail) {
            if (!detail || !detail.message) return;
            const id = this.nextId++;
            const type = ['success', 'error', 'warning', 'info'].includes(detail.type) ? detail.type : 'info';
            const titles = {
                success: 'Saved',
                error: 'Action failed',
                warning: 'Attention',
                info: 'Notice',
            };
            this.toasts.push({
                id,
                type,
                title: detail.title || titles[type],
                message: detail.message,
            });
            setTimeout(() => this.dismiss(id), 5000);
        },
        dismiss(id) {
            this.toasts = this.toasts.filter((t) => t.id !== id);
        },
    }));
}
