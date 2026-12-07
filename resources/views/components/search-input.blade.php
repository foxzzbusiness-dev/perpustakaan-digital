@props(['placeholder' => 'Cari judul atau ISBN...'])

<div class="relative">
    <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-muted" />
    <input type="search" placeholder="{{ $placeholder }}"
        {{ $attributes->merge(['class' => 'h-10 w-full rounded-xl border border-line bg-white pl-10 pr-4 text-sm placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20']) }}>
</div>