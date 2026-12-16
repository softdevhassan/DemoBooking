<div
    x-data="globalSearchModal(@js(route('search')))"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[95] bg-slate-950/60 flex items-start justify-center pt-16 md:pt-24 px-4"
    @click.self="closeModal()"
>
    <div class="w-full max-w-2xl rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-4 py-3 border-b border-slate-200 dark:border-slate-800">
            <i class="ri-search-line text-slate-400 text-lg"></i>
            <input
                x-ref="searchInput"
                x-model="query"
                @input="onInput()"
                @keydown.arrow-down.prevent="moveDown()"
                @keydown.arrow-up.prevent="moveUp()"
                @keydown.enter.prevent="selectCurrent()"
                type="text"
                placeholder="Search pages, sections, bilties, vouchers, accounts..."
                class="w-full bg-transparent text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none"
            />
            <span x-show="loading" class="h-4 w-4 rounded-full border-2 border-accent-500 border-t-transparent animate-spin shrink-0"></span>
            <button type="button" @click="closeModal()" class="text-xs px-2 py-1 rounded border border-slate-200 dark:border-slate-700 text-slate-400">Esc</button>
        </div>

        <div class="max-h-96 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
            <template x-if="results.length === 0 && !loading">
                <div class="px-4 py-8 text-center text-sm text-slate-400">Nothing found.</div>
            </template>
            <template x-for="(item, idx) in results" :key="idx">
                <button
                    type="button"
                    @mouseenter="selectedIndex = idx"
                    @click="navigate(item.url)"
                    class="w-full text-left px-4 py-2.5 flex items-center justify-between gap-3 transition-colors"
                    :class="selectedIndex === idx ? 'bg-accent-soft text-accent-600 dark:text-accent-400' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/60'"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <i :class="item.icon || 'ri-arrow-right-s-line'" class="text-base shrink-0"></i>
                        <div class="min-w-0">
                            <div class="text-sm font-medium truncate" x-text="item.title"></div>
                            <div class="text-xs text-slate-400 truncate" x-text="item.subtitle"></div>
                        </div>
                    </div>
                    <span class="text-[11px] px-2 py-0.5 rounded-full border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 shrink-0" x-text="item.layer"></span>
                </button>
            </template>
        </div>
    </div>
</div>
