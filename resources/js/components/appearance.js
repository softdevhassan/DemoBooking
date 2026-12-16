const COOKIE_NAME = 'demobooking_appearance';

function readCookieMap() {
    const match = document.cookie.match(new RegExp('(?:^|; )' + COOKIE_NAME + '=([^;]*)'));
    if (!match) return {};
    try {
        const parsed = JSON.parse(decodeURIComponent(match[1]));
        return typeof parsed === 'object' && parsed !== null ? parsed : {};
    } catch {
        return {};
    }
}

function writeCookieMap(map) {
    const encoded = encodeURIComponent(JSON.stringify(map));
    const maxAge = 60 * 60 * 24 * 365;
    document.cookie = `${COOKIE_NAME}=${encoded}; path=/; max-age=${maxAge}; SameSite=Lax`;
}

export function applyAppearance(mode, accent, userKey = 'guest', persist = true) {
    const validModes = ['system', 'light', 'dark'];
    const safeMode = validModes.includes(mode) ? mode : 'light';
    const safeAccent = /^#[0-9a-fA-F]{6}$/.test(accent || '') ? accent : '#3b82f6';

    const root = document.documentElement;
    root.setAttribute('data-theme-mode', safeMode);
    root.style.setProperty('--accent', safeAccent);
    root.style.setProperty('--accent-400', `color-mix(in oklab, ${safeAccent}, white 20%)`);
    root.style.setProperty('--accent-500', safeAccent);
    root.style.setProperty('--accent-600', `color-mix(in oklab, ${safeAccent}, black 15%)`);
    root.style.setProperty('--accent-700', `color-mix(in oklab, ${safeAccent}, black 30%)`);
    root.style.setProperty('--accent-soft', `color-mix(in oklab, ${safeAccent} 14%, transparent)`);

    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = safeMode === 'dark' || (safeMode === 'system' && prefersDark);
    root.classList.toggle('dark', isDark);
    root.style.colorScheme = isDark ? 'dark' : 'light';

    if (persist) {
        try {
            localStorage.setItem(`appearance.${userKey}`, JSON.stringify({ mode: safeMode, accent: safeAccent }));
        } catch {}
        const map = readCookieMap();
        map[userKey] = { mode: safeMode, accent: safeAccent };
        writeCookieMap(map);
    }

    window.dispatchEvent(new CustomEvent('appearance:changed', { detail: { mode: safeMode, accent: safeAccent, isDark } }));
}

export function registerAppearance() {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        const root = document.documentElement;
        const mode = root.getAttribute('data-theme-mode') || 'system';
        if (mode === 'system') {
            const accent = getComputedStyle(root).getPropertyValue('--accent').trim() || '#3b82f6';
            const userKey = root.getAttribute('data-user-key') || 'guest';
            applyAppearance('system', accent, userKey, false);
        }
    });

    window.Alpine.data('themeSwitcher', (initial) => ({
        open: false,
        mode: initial.mode || 'light',
        accent: initial.accent || '#3b82f6',
        userKey: initial.userKey || 'guest',
        init() {
            try {
                const stored = localStorage.getItem(`appearance.${this.userKey}`);
                if (stored) {
                    const p = JSON.parse(stored);
                    if (p?.mode) this.mode = p.mode;
                    if (p?.accent) this.accent = p.accent;
                }
            } catch {}
        },
        setMode(newMode) {
            this.mode = newMode;
            this.open = false;
            applyAppearance(this.mode, this.accent, this.userKey, true);
        },
    }));

    window.Alpine.data('profileAppearance', (initial) => ({
        mode: initial.mode || 'light',
        accent: initial.accent || '#3b82f6',
        defaultAccent: initial.defaultAccent || '#3b82f6',
        userKey: initial.userKey || 'guest',
        init() {
            try {
                const stored = localStorage.getItem(`appearance.${this.userKey}`);
                if (stored) {
                    const p = JSON.parse(stored);
                    if (p?.mode) this.mode = p.mode;
                    if (p?.accent) this.accent = p.accent;
                }
            } catch {}
        },
        presets: [
            { name: 'Blue', hex: '#3B82F6' },
            { name: 'Indigo', hex: '#6366F1' },
            { name: 'Emerald', hex: '#10B981' },
            { name: 'Rose', hex: '#F43F5E' },
            { name: 'Amber', hex: '#F59E0B' },
            { name: 'Violet', hex: '#8B5CF6' },
            { name: 'Teal', hex: '#14B8A6' },
            { name: 'Slate', hex: '#64748B' },
        ],
        selectMode(m) {
            this.mode = m;
            applyAppearance(this.mode, this.accent, this.userKey, true);
        },
        selectAccent(hex) {
            if (!/^#[0-9a-fA-F]{6}$/.test(hex)) {
                window.notify('error', 'Enter a valid 6-digit hex color such as #3B82F6.', 'Invalid color');
                return;
            }
            this.accent = hex.toUpperCase();
            applyAppearance(this.mode, this.accent, this.userKey, true);
        },
        resetDefaults() {
            this.mode = 'system';
            this.accent = this.defaultAccent;
            applyAppearance(this.mode, this.accent, this.userKey, true);
            window.notify('info', 'Appearance reset to device default.', 'Reset');
        },
    }));
}
