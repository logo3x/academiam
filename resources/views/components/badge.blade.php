@props(['status'])
@php
    $colors = ['success' => 'bg-green-100 text-green-900', 'warning' => 'bg-amber-100 text-amber-900', 'danger' => 'bg-red-100 text-red-900', 'info' => 'bg-sky-care text-brand-dark', 'gray' => 'bg-slate-100 text-slate-700'];
@endphp
<span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $colors[$status->getColor()] ?? $colors['gray'] }}">{{ $status->getLabel() }}</span>
