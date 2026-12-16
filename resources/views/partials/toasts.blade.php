@php
    $initialFlashes = [];
    foreach (['success', 'error', 'warning', 'info'] as $flashType) {
        if (session()->has($flashType)) {
            $initialFlashes[] = [
                'type' => $flashType,
                'message' => (string) session($flashType),
            ];
        }
    }
    if (isset($errors) && $errors->any()) {
        foreach ($errors->all() as $err) {
            $initialFlashes[] = [
                'type' => 'error',
                'title' => 'Validation error',
                'message' => (string) $err,
            ];
        }
    }
@endphp

<div
    x-data="toastManager(@js($initialFlashes))"
    @app-notify.window="push($event.detail)"
    class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 w-80 max-w-[calc(100vw-2.5rem)] pointer-events-none"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            role="alert"
            class="pointer-events-auto flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-sm text-slate-900 dark:text-slate-100"
        >
            <div
                class="h-8 w-8 rounded-lg flex items-center justify-center shrink-0"
                :class="{
                    'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400': toast.type === 'success',
                    'bg-rose-500/15 text-rose-600 dark:text-rose-400': toast.type === 'error',
                    'bg-amber-500/15 text-amber-600 dark:text-amber-400': toast.type === 'warning',
                    'bg-accent-soft text-accent-600 dark:text-accent-400': toast.type === 'info',
                }"
            >
                <i
                    class="text-lg"
                    :class="{
                        'ri-checkbox-circle-line': toast.type === 'success',
                        'ri-error-warning-line': toast.type === 'error',
                        'ri-alarm-warning-line': toast.type === 'warning',
                        'ri-information-line': toast.type === 'info',
                    }"
                ></i>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-xs font-semibold" x-text="toast.title"></div>
                <div class="text-xs text-slate-600 dark:text-slate-400 mt-0.5 break-words" x-text="toast.message"></div>
            </div>
            <button
                type="button"
                @click="dismiss(toast.id)"
                class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1 rounded-lg"
                aria-label="Close"
            >
                <i class="ri-close-line"></i>
            </button>
        </div>
    </template>
</div>
