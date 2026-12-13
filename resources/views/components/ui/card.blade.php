@props([
    'padding' => 'md',
    'as' => 'div',
])

@php
    $paddings = [
        'none' => '',
        'sm' => 'p-5',
        'md' => 'p-6 md:p-8',
        'lg' => 'p-8 md:p-10',
    ];
@endphp

<{{ $as }} {{ $attributes->merge(['class' => 'bg-surface border border-line rounded-lg ' . ($paddings[$padding] ?? $paddings['md'])]) }}>
    {{ $slot }}
</{{ $as }}>

