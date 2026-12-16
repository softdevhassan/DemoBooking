@php
    $themeMode = $appearance['mode'] ?? 'light';
    $accentHex = $appearance['accent'] ?? ($brand['default_accent'] ?? '#3b82f6');
    $userKey = $appearance['userKey'] ?? 'guest';
@endphp
<style id="dynamic-accent-vars">
    :root {
        --accent: {{ $accentHex }};
        --accent-400: color-mix(in oklab, var(--accent), white 20%);
        --accent-500: var(--accent);
        --accent-600: color-mix(in oklab, var(--accent), black 15%);
        --accent-700: color-mix(in oklab, var(--accent), black 30%);
        --accent-soft: color-mix(in oklab, var(--accent) 14%, transparent);
    }
</style>
<script>
    (function () {
        var root = document.documentElement;
        var userKey = root.getAttribute('data-user-key') || 'guest';
        var mode = root.getAttribute('data-theme-mode') || 'light';
        var accent = @json($accentHex);
        try {
            var stored = localStorage.getItem('appearance.' + userKey);
            if (stored) {
                var parsed = JSON.parse(stored);
                if (parsed && ['light', 'dark', 'system'].indexOf(parsed.mode) !== -1) {
                    mode = parsed.mode;
                }
                if (parsed && /^#[0-9a-fA-F]{6}$/.test(parsed.accent || '')) {
                    accent = parsed.accent;
                }
            }
        } catch (e) {}
        root.setAttribute('data-theme-mode', mode);
        root.style.setProperty('--accent', accent);
        root.style.setProperty('--accent-400', 'color-mix(in oklab, ' + accent + ', white 20%)');
        root.style.setProperty('--accent-500', accent);
        root.style.setProperty('--accent-600', 'color-mix(in oklab, ' + accent + ', black 15%)');
        root.style.setProperty('--accent-700', 'color-mix(in oklab, ' + accent + ', black 30%)');
        root.style.setProperty('--accent-soft', 'color-mix(in oklab, ' + accent + ' 14%, transparent)');

        var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        var isDark = mode === 'dark' || (mode === 'system' && prefersDark);
        if (isDark) root.classList.add('dark'); else root.classList.remove('dark');
        root.style.colorScheme = isDark ? 'dark' : 'light';
    })();
</script>
