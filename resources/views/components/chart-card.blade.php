@props(['title' => '', 'chart' => []])

<div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 flex flex-col min-w-0 w-full overflow-hidden">
    @if($title !== '')
        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-200 mb-3">{{ $title }}</h3>
    @endif
    <div x-data="chartCard(@js($chart))" class="relative h-64 md:h-72 min-w-0 w-full">
        <template x-if="hasData">
            <canvas x-ref="canvas"></canvas>
        </template>
        <template x-if="!hasData">
            <div class="h-full flex items-center justify-center text-sm text-slate-400">
                Nothing here yet.
            </div>
        </template>
    </div>
</div>
