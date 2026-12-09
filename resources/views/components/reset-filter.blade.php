@props(['href', 'keys' => ['q', 'status', 'kategori', 'penerbit', 'format']])

@if (request()->hasAny($keys) && collect($keys)->contains(fn ($k) => filled(request($k))))
    <a href="{{ $href }}"
        {{ $attributes->merge(['class' => 'inline-flex h-10 cursor-pointer items-center gap-1.5 rounded-xl border border-line bg-white px-4 text-sm font-semibold text-ink hover:bg-surface']) }}>
        <x-lucide-rotate-ccw class="size-4" /> Reset
    </a>
@endif