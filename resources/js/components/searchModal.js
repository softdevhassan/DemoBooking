export function registerSearchModal() {
    window.Alpine.data('globalSearchModal', (searchUrl) => ({
        open: false,
        query: '',
        loading: false,
        results: [],
        selectedIndex: 0,
        debounceTimer: null,
        init() {
            window.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    this.openModal();
                } else if (e.key === 'Escape' && this.open) {
                    this.closeModal();
                }
            });
            window.addEventListener('open-global-search', () => this.openModal());
        },
        openModal() {
            this.open = true;
            this.selectedIndex = 0;
            this.$nextTick(() => {
                this.$refs.searchInput?.focus();
            });
            if (this.results.length === 0) {
                this.fetchResults();
            }
        },
        closeModal() {
            this.open = false;
        },
        onInput() {
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => this.fetchResults(), 200);
        },
        async fetchResults() {
            this.loading = true;
            try {
                const res = await fetch(`${searchUrl}?q=${encodeURIComponent(this.query)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (res.ok) {
                    const json = await res.json();
                    this.results = Array.isArray(json.results) ? json.results : [];
                    this.selectedIndex = 0;
                }
            } catch {
                this.results = [];
            } finally {
                this.loading = false;
            }
        },
        moveDown() {
            if (this.results.length === 0) return;
            this.selectedIndex = (this.selectedIndex + 1) % this.results.length;
        },
        moveUp() {
            if (this.results.length === 0) return;
            this.selectedIndex = (this.selectedIndex - 1 + this.results.length) % this.results.length;
        },
        selectCurrent() {
            const item = this.results[this.selectedIndex];
            if (item && item.url) {
                this.closeModal();
                window.location.href = item.url;
            }
        },
        navigate(url) {
            this.closeModal();
            window.location.href = url;
        },
    }));
}
