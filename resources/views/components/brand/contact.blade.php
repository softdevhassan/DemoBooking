<div class="text-xs text-slate-600 dark:text-slate-400 space-y-0.5">
    @if(!empty($brand['address']))
        <div>{{ $brand['address'] }}</div>
    @endif
    <div class="flex flex-wrap gap-x-3 gap-y-0.5">
        @if(!empty($brand['phones']))
            <span>{{ implode(' | ', $brand['phones']) }}</span>
        @endif
        @if(!empty($brand['email']))
            <span>{{ $brand['email'] }}</span>
        @endif
    </div>
</div>
