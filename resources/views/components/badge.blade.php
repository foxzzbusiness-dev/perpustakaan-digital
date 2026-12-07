@props(['variant' => 'success'])

@php
    $variants = [
        'success' => 'bg-green-50 text-success',
        'info'    => 'bg-soft text-brand',
        'neutral' => 'bg-surface text-muted',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-md px-2.5 py-1 text-xs font-medium ' . ($variants[$variant] ?? $variants['success'])]) }}>
    {{ $slot }}
</span>