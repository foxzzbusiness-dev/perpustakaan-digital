@props(['title', 'category' => 'Umum', 'footer' => '', 'image' => null, 'tone' => null])

@php
    $tones = [
        'navy'   => 'bg-[#172554] text-white border-white/40',
        'green'  => 'bg-[#D9E4D8] text-[#1F4D3A] border-[#1F4D3A]/40',
        'sky'    => 'bg-[#DCEBF0] text-[#1D4A63] border-[#1D4A63]/40',
        'peach'  => 'bg-[#F2D9BC] text-[#6B3E1D] border-[#6B3E1D]/40',
        'stone'  => 'bg-[#E0DCD0] text-[#4A4535] border-[#4A4535]/40',
        'maroon' => 'bg-[#7F302E] text-white border-white/40',
    ];
    $keys = array_keys($tones);
    $tone = $tone ?? $keys[crc32($category) % count($keys)];
@endphp

<div {{ $attributes->merge(['class' => 'relative aspect-[3/4] overflow-hidden rounded-xl ' . $tones[$tone]]) }}>
    <div class="flex h-full flex-col p-4">
        <span class="text-[10px] font-medium uppercase tracking-wide opacity-90">{{ $category }}</span>
        <h3 class="mt-4 text-lg font-bold leading-tight">{{ $title }}</h3>
        <div class="mt-auto border-t pt-2 text-[10px] uppercase opacity-80">{{ $footer }}</div>
    </div>

    @if ($image)
        <img src="{{ $image }}" alt="{{ $title }}" onerror="this.remove()"
             class="absolute inset-0 size-full object-cover">
    @endif
</div>