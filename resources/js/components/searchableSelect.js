function enhanceSelect(select) {
    if (select.dataset.searchableInit === '1' || select.dataset.noSearch === '1' || select.multiple) {
        return;
    }
    select.dataset.searchableInit = '1';

    const wrapper = document.createElement('div');
    wrapper.className = 'relative w-full searchable-select-wrapper';
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);

    select.classList.add('sr-only', 'pointer-events-none');
    select.tabIndex = -1;

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'w-full flex items-center justify-between gap-2 px-3 py-2 text-sm text-left rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-accent-500';
    trigger.innerHTML = '<span class="truncate ss-label"></span><i class="ri-arrow-down-s-line text-slate-400 shrink-0"></i>';
    wrapper.appendChild(trigger);

    const dropdown = document.createElement('div');
    dropdown.className = 'hidden fixed z-[90] rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm overflow-hidden';
    dropdown.innerHTML = `
        <div class="p-2 border-b border-slate-200 dark:border-slate-800">
            <input type="text" placeholder="Search..." class="ss-search w-full px-2.5 py-1.5 text-sm rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
        </div>
        <div class="ss-options max-h-56 overflow-y-auto py-1 text-sm"></div>
    `;
    document.body.appendChild(dropdown);
    dropdown.addEventListener('click', (event) => event.stopPropagation());

    const labelSpan = trigger.querySelector('.ss-label');
    const searchInput = dropdown.querySelector('.ss-search');
    const optionsBox = dropdown.querySelector('.ss-options');

    function syncLabel() {
        const opt = select.options[select.selectedIndex];
        labelSpan.textContent = opt ? opt.textContent.trim() : 'Select...';
        if (!opt || opt.value === '') {
            labelSpan.classList.add('text-slate-400');
        } else {
            labelSpan.classList.remove('text-slate-400');
        }
    }

    function renderOptions(filter = '') {
        optionsBox.innerHTML = '';
        const q = filter.trim().toLowerCase();
        let count = 0;
        Array.from(select.options).forEach((opt) => {
            if (q && !opt.textContent.toLowerCase().includes(q)) return;
            count++;
            const btn = document.createElement('button');
            btn.type = 'button';
            const selected = opt.value === select.value;
            btn.className = `w-full text-left px-3 py-1.5 flex items-center justify-between gap-2 hover:bg-accent-soft ${selected ? 'bg-accent-soft text-accent-600 dark:text-accent-400 font-medium' : 'text-slate-700 dark:text-slate-200'}`;
            btn.textContent = opt.textContent.trim();
            if (opt.disabled) {
                btn.disabled = true;
                btn.classList.add('opacity-50');
            }
            btn.addEventListener('click', () => {
                select.value = opt.value;
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
                syncLabel();
                close();
            });
            optionsBox.appendChild(btn);
        });
        if (count === 0) {
            const empty = document.createElement('div');
            empty.className = 'px-3 py-2 text-xs text-slate-400';
            empty.textContent = 'Nothing found.';
            optionsBox.appendChild(empty);
        }
    }

    function positionDropdown() {
        const rect = trigger.getBoundingClientRect();
        dropdown.style.width = `${Math.max(rect.width, 200)}px`;
        dropdown.style.left = `${rect.left}px`;
        const spaceBelow = window.innerHeight - rect.bottom;
        if (spaceBelow < 240 && rect.top > 240) {
            dropdown.style.top = 'auto';
            dropdown.style.bottom = `${window.innerHeight - rect.top + 4}px`;
        } else {
            dropdown.style.bottom = 'auto';
            dropdown.style.top = `${rect.bottom + 4}px`;
        }
    }

    function open() {
        if (select.disabled) return;
        document.querySelectorAll('.ss-open').forEach((el) => el.classList.add('hidden'));
        renderOptions('');
        positionDropdown();
        dropdown.classList.remove('hidden');
        dropdown.classList.add('ss-open');
        searchInput.value = '';
        setTimeout(() => searchInput.focus(), 10);
    }

    function close() {
        dropdown.classList.add('hidden');
        dropdown.classList.remove('ss-open');
    }

    trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        if (dropdown.classList.contains('hidden')) open();
        else close();
    });

    searchInput.addEventListener('input', () => renderOptions(searchInput.value));
    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') close();
    });

    document.addEventListener('click', (e) => {
        if (!wrapper.contains(e.target) && !dropdown.contains(e.target)) close();
    });

    select.addEventListener('change', syncLabel);

    const optObserver = new MutationObserver(() => syncLabel());
    optObserver.observe(select, { childList: true, subtree: true, attributes: true });

    syncLabel();
}

export function initSearchableSelects() {
    document.querySelectorAll('select').forEach(enhanceSelect);

    const observer = new MutationObserver((mutations) => {
        for (const m of mutations) {
            for (const node of m.addedNodes) {
                if (!(node instanceof HTMLElement)) continue;
                if (node.tagName === 'SELECT') enhanceSelect(node);
                node.querySelectorAll?.('select').forEach(enhanceSelect);
            }
        }
    });
    observer.observe(document.body, { childList: true, subtree: true });
}
