@props([
    'size' => 'md',
    'variant' => 'black',
    'iconOnly' => false,
])

@php
    $wordmarkSizes = [
        'xs' => 'h-4 w-auto',
        'sm' => 'h-6 w-auto',
        'md' => 'h-7 w-auto',
        'lg' => 'h-9 w-auto',
    ];

    $iconSizes = [
        'xs' => 'w-4 h-4',
        'sm' => 'w-6 h-6',
        'md' => 'w-8 h-8',
        'lg' => 'w-10 h-10',
    ];

    $isBrown = $variant === 'brown';
    $assetPath = match (true) {
        $iconOnly && $isBrown => 'images/brown_logo.png',
        $iconOnly && ! $isBrown => 'images/black_logo.png',
        ! $iconOnly && $isBrown => 'images/brown_logo_text.png',
        default => 'images/black_logo_text.png',
    };

    $sizeClasses = $iconOnly
        ? ($iconSizes[$size] ?? $iconSizes['md'])
        : ($wordmarkSizes[$size] ?? $wordmarkSizes['md']);
@endphp

<img
    src="{{ asset($assetPath) }}"
    alt="{{ $attributes->get('alt', 'Auditor-IA') }}"
    decoding="async"
    draggable="false"
    {{ $attributes->except('alt')->merge(['class' => "inline-block object-contain select-none shrink-0 {$sizeClasses}"]) }}
>

