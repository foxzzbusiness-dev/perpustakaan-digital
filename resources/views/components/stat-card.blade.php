@props(['label', 'value', 'note' => null, 'icon'])

<div class="rounded-xl border border-line bg-white p-4">
    <div class="flex items-center gap-2 text-xs text-muted">
        <x-dynamic-component :component="'lucide-' . $icon" class="size-5 text-brand" />
        {{ $label }}
    </div>
    <p class="mt-3 text-2xl font-bold text-ink">{{ $value }}</p>
    @if ($note)
        <p class="mt-1 text-[11px] text-muted">{{ $note }}</p>
    @endif
</div>