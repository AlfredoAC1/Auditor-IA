@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 font-medium rounded-md border transition-colors duration-150 '
        . 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent '
        . 'disabled:opacity-50 disabled:pointer-events-none whitespace-nowrap';

    $variants = [
        'primary' => 'bg-accent border-accent text-white hover:bg-accent-hover hover:border-accent-hover',
        'secondary' => 'bg-surface border-line-strong text-ink hover:bg-subtle',
        'ghost' => 'bg-transparent border-transparent text-ink-muted hover:text-ink hover:bg-subtle',
        'danger' => 'bg-surface border-critical/30 text-critical hover:bg-critical-soft',
    ];

    $sizes = [
        'sm' => 'h-8 px-3 text-[13px]',
        'md' => 'h-10 px-4 text-sm',
        'lg' => 'h-12 px-6 text-[15px]',
    ];

    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif

