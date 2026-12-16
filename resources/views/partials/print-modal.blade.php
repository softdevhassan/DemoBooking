<div id="print-modal" class="hidden fixed inset-0 z-[100] bg-slate-950/60 flex items-center justify-center md:p-6">
    <div class="w-full h-full md:max-w-5xl md:h-[90vh] bg-white dark:bg-slate-900 md:rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm flex flex-col overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900">
            <div class="flex items-center gap-2 min-w-0">
                <i class="ri-printer-line text-accent-500 text-lg shrink-0"></i>
                <h3 id="print-modal-title" class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate">Print Preview</h3>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    onclick="window.triggerModalPrint()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-printer-line"></i>
                    <span>Print</span>
                </button>
                <button
                    type="button"
                    onclick="window.closePrintModal()"
                    class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-900 dark:hover:text-slate-100"
                    aria-label="Close"
                >
                    <i class="ri-close-line text-lg"></i>
                </button>
            </div>
        </div>
        <div class="relative flex-1 bg-slate-100 dark:bg-slate-950">
            <div id="print-modal-spinner" class="hidden absolute inset-0 flex items-center justify-center bg-white/80 dark:bg-slate-950/80 z-10">
                <div class="h-8 w-8 rounded-full border-2 border-accent-500 border-t-transparent animate-spin"></div>
            </div>
            <iframe id="print-iframe" title="Print document" class="w-full h-full border-0 bg-white"></iframe>
        </div>
    </div>
</div>
