@props([
    'creditsRemaining',
    'creditsQuota',
    'creditRefreshInterval',
    'periodExpiresAt',
    'planSlug',
    'planName',
    'allowsModelSelection' => false,
])

@php
    $unlimited = $creditsQuota === 0 || $creditRefreshInterval === 'none';
    $percent   = $unlimited ? 100 : ($creditsQuota > 0 ? min(100, ($creditsRemaining / $creditsQuota) * 100) : 0);
    $depleted  = !$unlimited && $creditsRemaining <= 0;
    $critical  = !$unlimited && !$depleted && $percent < 15;
    $low       = !$unlimited && !$depleted && !$critical && $percent < 35;

    $barColor = match(true) {
        $depleted => 'bg-critical',
        $critical => 'bg-critical',
        $low      => 'bg-risk',
        default   => 'bg-accent',
    };

    $refreshLabel = match($creditRefreshInterval) {
        'weekly'  => 'semanal',
        'monthly' => 'mensual',
        default   => 'sin renovación',
    };

    $timeLabel = null;
    if ($periodExpiresAt !== null) {
        $diff = now()->diffAsCarbonInterval($periodExpiresAt, false);
        if ($diff->totalSeconds <= 0) {
            $timeLabel = 'Renovación pendiente';
        } elseif ($diff->totalDays >= 1) {
            $days = (int) $diff->totalDays;
            $timeLabel = "Renueva en {$days} " . ($days === 1 ? 'día' : 'días');
        } else {
            $hours = max(1, (int) $diff->totalHours);
            $timeLabel = "Renueva en {$hours} " . ($hours === 1 ? 'hora' : 'horas');
        }
    }

    $tierDisplay = match($planSlug) {
        'pro'      => 'Pro — Todos los modelos',
        'lifetime' => 'Lifetime — Ilimitado',
        default    => 'Free — Modelos básicos',
    };

    $tierTone = ($planSlug === 'pro' || $planSlug === 'lifetime') ? 'accent' : 'neutral';
@endphp

<x-ui.card id="ai-credits-card" padding="md" class="flex flex-col gap-5">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-line pb-4">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h2 class="text-2xl tracking-tight">Créditos IA</h2>
                <x-ui.badge :tone="$tierTone">{{ $tierDisplay }}</x-ui.badge>
            </div>
            <p class="text-xs text-ink-muted">
                Renovación {{ $refreshLabel }}
                @if($timeLabel !== null)
                    · <span class="{{ $depleted || $critical ? 'text-critical font-medium' : 'text-ink-muted' }}">{{ $timeLabel }}</span>
                @endif
            </p>
        </div>
        @if($planSlug === 'free')
            <x-ui.button size="sm" variant="secondary" :href="route('landing') . '#planes'" class="self-start sm:self-auto shrink-0">
                Obtener más
            </x-ui.button>
        @endif
    </div>

    <div class="flex flex-col gap-3">
        @if($unlimited)
            <div class="flex items-center gap-4">
                <span class="font-serif text-5xl text-ink leading-none">∞</span>
                <div class="flex flex-col gap-0.5">
                    <span class="text-sm font-semibold text-ink">Créditos ilimitados</span>
                    <span class="text-xs text-ink-muted">Tu plan Lifetime incluye acceso sin restricciones</span>
                </div>
            </div>
        @else
            <div class="flex items-end justify-between gap-3">
                <div class="flex items-baseline gap-2">
                    <span class="font-serif text-5xl leading-none {{ $depleted || $critical ? 'text-critical' : ($low ? 'text-risk' : 'text-ink') }}">
                        {{ number_format($creditsRemaining, 0, ',', '.') }}
                    </span>
                    <span class="font-mono text-sm text-ink-subtle">/ {{ number_format($creditsQuota, 0, ',', '.') }}</span>
                </div>
                <span class="text-xs text-ink-muted pb-1">créditos restantes</span>
            </div>

            <div class="flex flex-col gap-1.5">
                <div class="h-2 rounded-full border border-line bg-subtle overflow-hidden">
                    <div class="h-full transition-all duration-150 {{ $barColor }}" style="width: {{ number_format($percent, 2, '.', '') }}%"></div>
                </div>
                <div class="flex items-center justify-between text-xs text-ink-muted">
                    <span>{{ number_format($percent, 0) }}% disponible</span>
                    @if($depleted)
                        <span class="text-critical font-medium">Sin créditos · análisis bloqueados</span>
                    @elseif($critical)
                        <span class="text-critical font-medium">Créditos críticos — pronto se agotarán</span>
                    @elseif($low)
                        <span class="text-risk font-medium">Créditos bajos</span>
                    @endif
                </div>
            </div>
        @endif
    </div>

    @if(!$unlimited)
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-3 border-t border-line">
            @foreach([
                ['label' => 'Básico', 'cost' => '1 cr.', 'dot' => 'bg-ink-subtle'],
                ['label' => 'Estándar', 'cost' => '2 cr.', 'dot' => 'bg-ink-muted'],
                ['label' => 'Avanzado', 'cost' => '3 cr.', 'dot' => 'bg-risk'],
                ['label' => 'Premium', 'cost' => '4 cr.', 'dot' => 'bg-accent'],
            ] as $tier)
                <div class="flex items-center gap-2 text-xs text-ink-muted">
                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $tier['dot'] }}"></span>
                    <span>
                        {{ $tier['label'] }}
                        <span class="text-ink-subtle">·</span>
                        <strong class="font-medium text-ink">{{ $tier['cost'] }}</strong>
                    </span>
                </div>
            @endforeach
        </div>
    @endif

    @if($allowsModelSelection)
        <p class="text-xs text-ink-muted border-t border-line pt-3">
            Puedes seleccionar el modelo IA al realizar cada análisis. Los modelos más potentes consumen más créditos.
        </p>
    @endif
</x-ui.card>
