export function registerDropzone() {
    window.Alpine.data('fileDropzone', (config = {}) => ({
        dragging: false,
        fileName: '',
        previewUrl: config.initialUrl || '',
        maxSizeMb: config.maxSizeMb || 5,
        acceptTypes: config.acceptTypes || [],
        handleDrop(e) {
            e.preventDefault();
            this.dragging = false;
            const files = e.dataTransfer?.files;
            if (!files || files.length === 0) return;
            this.assignFile(files[0]);
        },
        handleSelect(e) {
            const files = e.target.files;
            if (!files || files.length === 0) return;
            this.assignFile(files[0]);
        },
        assignFile(file) {
            if (file.size > this.maxSizeMb * 1024 * 1024) {
                window.notify('error', `File exceeds ${this.maxSizeMb} MB limit.`, 'File too large');
                this.clear();
                return;
            }
            if (this.acceptTypes.length > 0 && !this.acceptTypes.some((t) => file.type === t || file.name.toLowerCase().endsWith(t))) {
                window.notify('error', 'Unsupported file format selected.', 'Invalid file');
                this.clear();
                return;
            }
            const dt = new DataTransfer();
            dt.items.add(file);
            if (this.$refs.input) {
                this.$refs.input.files = dt.files;
            }
            this.fileName = file.name;
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    this.previewUrl = ev.target?.result || '';
                };
                reader.readAsDataURL(file);
            } else {
                this.previewUrl = '';
            }
        },
        clear() {
            this.fileName = '';
            this.previewUrl = '';
            if (this.$refs.input) {
                this.$refs.input.value = '';
            }
        },
    }));
}
