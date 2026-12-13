@props([
    'tone' => 'neutral',
    'dot' => false,
])

@php
    $tones = [
        'neutral' => ['bg-subtle text-ink-muted border-line', 'bg-ink-subtle'],
        'accent' => ['bg-accent-soft text-accent border-accent/20', 'bg-accent'],
        'risk' => ['bg-risk-soft text-risk border-risk/25', 'bg-risk'],
        'compliance' => ['bg-compliance-soft text-compliance border-compliance/20', 'bg-compliance'],
        'critical' => ['bg-critical-soft text-critical border-critical/20', 'bg-critical'],
    ];
    [$toneClasses, $dotClass] = $tones[$tone] ?? $tones['neutral'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border text-xs font-medium ' . $toneClasses]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>

