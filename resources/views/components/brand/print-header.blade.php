@props(['title' => '', 'number' => null])

<div class="flex items-start justify-between gap-4 pb-4 mb-4 border-b-2" style="border-color: var(--accent);">
    <div class="flex items-center gap-3">
        @if(!empty($brand['logo']))
            <img src="{{ $brand['logo'] }}" alt="{{ $brand['name'] }}" class="h-12 w-12 object-contain rounded-lg" />
        @else
            <div class="h-12 w-12 rounded-lg flex items-center justify-center text-white font-bold text-lg" style="background-color: var(--accent);">
                {{ $brand['short_name'] }}
            </div>
        @endif
        <div>
            <div class="text-lg font-bold text-slate-900 leading-tight">{{ $brand['full_name'] }}</div>
            @if(!empty($brand['tagline']))
                <div class="text-xs text-slate-600">{{ $brand['tagline'] }}</div>
            @endif
        </div>
    </div>
    <div class="text-right text-xs text-slate-700 space-y-0.5 max-w-xs">
        @if(!empty($brand['address']))
            <div>{{ $brand['address'] }}</div>
        @endif
        @if(!empty($brand['phones']))
            <div>{{ implode(' | ', $brand['phones']) }}</div>
        @endif
        @if(!empty($brand['email']))
            <div>{{ $brand['email'] }}</div>
        @endif
    </div>
</div>

@if($title !== '' || $number !== null)
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-bold text-slate-900" style="color: var(--accent-700);">{{ $title }}</h1>
        @if($number !== null)
            <div class="text-base font-bold px-3 py-1 rounded-lg border" style="border-color: var(--accent); background-color: var(--accent-soft); color: var(--accent-700);">
                {{ $number }}
            </div>
        @endif
    </div>
@endif
