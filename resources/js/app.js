import Alpine from 'alpinejs';
import AOS from 'aos';
import { registerAppearance } from './components/appearance.js';
import { registerToast } from './components/toast.js';
import { registerPrintModal } from './components/printModal.js';
import { registerSearchModal } from './components/searchModal.js';
import { registerDropzone } from './components/dropzone.js';
import { registerChartCard } from './components/chart.js';
import { registerTopbar } from './components/topbar.js';
import { initSearchableSelects } from './components/searchableSelect.js';

window.Alpine = Alpine;

registerAppearance();
registerToast();
registerPrintModal();
registerSearchModal();
registerDropzone();
registerChartCard();
registerTopbar();

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    AOS.init({ duration: 300, once: true });
    initSearchableSelects();
});

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.dataset.noLoading === '1') return;
    const btn = form.querySelector('button[type="submit"], input[type="submit"]');
    if (btn && !btn.disabled) {
        btn.classList.add('btn-loading');
        btn.disabled = true;
    }
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('.btn-loading').forEach((btn) => {
        btn.classList.remove('btn-loading');
        btn.disabled = false;
    });
});
