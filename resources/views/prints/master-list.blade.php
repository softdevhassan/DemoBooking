@extends('layouts.print')

@section('title', $title ?? 'Directory')

@section('content')
    <x-brand.print-header :title="$title ?? 'Directory'" :number="count($rows ?? []) . ' Records'" />

    <table class="w-full text-xs border-collapse border border-slate-300">
        <thead>
            <tr class="bg-slate-100" style="border-bottom: 2px solid var(--accent);">
                @foreach(($columns ?? []) as $col)
                    @php
                        $alignClass = match ($col['align'] ?? 'left') {
                            'center' => 'text-center',
                            'right' => 'text-right',
                            default => 'text-left',
                        };
                    @endphp
                    <th class="border border-slate-300 px-2.5 py-2 font-semibold text-slate-800 {{ $alignClass }}">
                        {{ $col['label'] ?? '' }}
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse(($rows ?? []) as $row)
                <tr class="even:bg-slate-50/60">
                    @foreach(($columns ?? []) as $idx => $col)
                        @php
                            $align = $col['align'] ?? 'left';
                            $cellClass = match ($align) {
                                'center' => 'text-center',
                                'right' => 'text-right tabular-nums',
                                default => 'text-left',
                            };
                        @endphp
                        <td class="border border-slate-300 px-2.5 py-1.5 text-slate-800 {{ $cellClass }}">
                            {{ $row[$idx] ?? '-' }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ max(count($columns ?? []), 1) }}" class="border border-slate-300 px-3 py-6 text-center text-slate-500">
                        Nothing found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
