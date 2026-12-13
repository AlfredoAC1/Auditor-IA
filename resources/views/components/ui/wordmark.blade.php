@props([
    'size' => 'md',
])

@php
    $sizes = [
        'sm' => ['text-lg', 'w-6 h-6 text-[13px]'],
        'md' => ['text-[22px]', 'w-7 h-7 text-[15px]'],
        'lg' => ['text-3xl', 'w-9 h-9 text-lg'],
    ];
    [$textSize, $markSize] = $sizes[$size] ?? $sizes['md'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <span class="{{ $markSize }} inline-flex items-center justify-center rounded-md bg-ink text-canvas font-serif font-medium leading-none" aria-hidden="true">§</span>
    <span class="{{ $textSize }} font-serif font-medium tracking-tight text-ink leading-none">Auditor<span class="text-ink-muted">-IA</span></span>
</span>

