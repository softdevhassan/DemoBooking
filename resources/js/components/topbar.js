export function registerTopbar() {
    window.Alpine.data('topbarClock', () => ({
        timeText: '',
        dateText: '',
        timer: null,
        init() {
            const update = () => {
                const now = new Date();
                this.timeText = now.toLocaleTimeString('en-US', {
                    hour: 'numeric',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true,
                });
                this.dateText = now.toLocaleDateString('en-US', {
                    weekday: 'short',
                    month: 'short',
                    day: 'numeric',
                });
            };
            update();
            this.timer = setInterval(update, 1000);
        },
        destroy() {
            if (this.timer) clearInterval(this.timer);
        },
    }));

    window.Alpine.data('smartAlertsMenu', (initial) => ({
        open: false,
        unreadCount: initial.unreadCount || 0,
        alerts: initial.alerts || [],
        markReadUrl: initial.markReadUrl || '',
        markAllUrl: initial.markAllUrl || '',
        csrf: initial.csrf || '',
        async markRead(alert) {
            if (!alert.read && this.markReadUrl) {
                alert.read = true;
                this.unreadCount = this.alerts.filter((a) => !a.read).length;
                await fetch(this.markReadUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({ key: alert.key }),
                }).catch(() => {});
            }
            if (alert.url) {
                window.location.href = alert.url;
            }
        },
        async markAllRead() {
            if (!this.markAllUrl) return;
            this.alerts.forEach((a) => { a.read = true; });
            this.unreadCount = 0;
            await fetch(this.markAllUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrf,
                    Accept: 'application/json',
                },
            }).catch(() => {});
        },
    }));
}
