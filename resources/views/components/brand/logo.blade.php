@props(['class' => 'h-9 w-9', 'short' => false])

@if(!empty($brand['logo']))
    <img src="{{ $brand['logo'] }}" alt="{{ $brand['name'] }}" {{ $attributes->merge(['class' => $class.' object-contain rounded-lg']) }} />
@else
    <span {{ $attributes->merge(['class' => $class.' inline-flex items-center justify-center rounded-lg bg-accent-500 text-white font-bold text-sm select-none shrink-0']) }}>
        {{ $short ? $brand['short_name'] : strtoupper(substr($brand['name'], 0, 1)) }}
    </span>
@endif
