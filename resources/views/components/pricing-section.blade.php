@php
    $plans = config('billing.plans', []);
    $formatPrice = fn (?int $clp): string => $clp === null ? '—' : '$' . number_format($clp, 0, ',', '.');
    $formatLimit = fn (?int $value, string $suffix = ''): string => $value === null ? 'Ilimitado' : number_format($value, 0, ',', '.') . $suffix;
    $formatStorage = function (?int $bytes): string {
        if ($bytes === null) {
            return 'Ilimitado';
        }
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 0) . ' GB';
        }

        return number_format($bytes / 1048576, 0) . ' MB';
    };
    $modelTiers = [
        ['Modelo Básico', '1.0×', 'Revisiones rápidas y resúmenes generales de contratos.'],
        ['Modelo Estándar', '2.0×', 'Mayor detalle en el análisis de cláusulas y obligaciones.'],
        ['Modelo Avanzado', '3.0×', 'Auditoría profunda de riesgos y detección de ambigüedades.'],
        ['Modelo Premium', '4.0×', 'Máxima capacidad de razonamiento para contratos complejos.'],
    ];
@endphp

<section id="planes" class="scroll-mt-20 py-24 md:py-28">
    <div class="max-w-6xl mx-auto px-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-8 mb-14">
            <div class="max-w-2xl">
                <p class="text-sm text-ink-muted mb-4">Planes</p>
                <h2 class="text-4xl md:text-5xl leading-tight mb-4">Planes y precios</h2>
                <p class="text-lg text-ink-muted leading-relaxed">Elija el plan que se adapte a su volumen de contratos. Cambie o cancele cuando quiera.</p>
            </div>

            {{-- Billing toggle --}}
            <div class="flex flex-col items-start md:items-end gap-2" data-pricing-root>
                <div class="inline-flex p-1 bg-subtle border border-line rounded-md" role="group" aria-label="Periodo de facturación">
                    <button type="button" data-billing-toggle="monthly" aria-pressed="true"
                        class="pricing-toggle px-4 h-8 rounded text-sm font-medium transition-colors bg-surface text-ink border border-line">
                        Mensual
                    </button>
                    <button type="button" data-billing-toggle="yearly" aria-pressed="false"
                        class="pricing-toggle px-4 h-8 rounded text-sm font-medium transition-colors text-ink-muted hover:text-ink border border-transparent">
                        Anual
                    </button>
                </div>
                <p class="text-xs text-ink-muted">
                    <span data-yearly-badge class="hidden">Ahorre 2 meses con facturación anual en Pro</span>
                    <span data-monthly-badge>Facturación flexible mes a mes</span>
                </p>
            </div>
        </div>

        <div class="grid md:grid-cols-3 gap-6 items-stretch mb-10">
            @foreach ($plans as $slug => $plan)
                @php
                    $isPopular = ! empty($plan['popular']);
                    $isLifetime = ($plan['billing_type'] ?? '') === 'lifetime';
                    $isFree = ! empty($plan['is_free']);
                    $isLimitedOffer = ! empty($plan['limited_offer']);
                    $planCtaUrl = ($isStaticDemo ?? false) ? route('demo.dashboard') : route('login');
                @endphp

                <div @class([
                    'relative flex flex-col gap-7 p-8 bg-surface rounded-lg border',
                    'border-accent' => $isPopular,
                    'border-line' => ! $isPopular,
                ])>
                    <div class="flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-lg">{{ $plan['name'] }}</h3>
                            @if ($isPopular)
                                <x-ui.badge tone="accent">Más popular</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-sm text-ink-muted leading-relaxed min-h-[44px]">{{ $plan['description'] }}</p>
                    </div>

                    {{-- Price display --}}
                    <div class="flex flex-col gap-1 min-h-[76px] pb-6 border-b border-line">
                        @if ($isFree)
                            <div class="flex items-baseline gap-1.5">
                                <span class="font-serif text-5xl text-ink tracking-tight">$0</span>
                                <span class="text-sm text-ink-muted">/ siempre</span>
                            </div>
                            <span class="text-xs text-ink-subtle">Sin tarjeta de crédito</span>
                        @elseif ($isLifetime)
                            <div class="flex items-baseline gap-2 flex-wrap">
                                <span class="font-serif text-5xl text-ink tracking-tight">{{ $formatPrice($plan['price_lifetime_clp'] ?? null) }}</span>
                                @if ($isLimitedOffer)
                                    <x-ui.badge tone="risk">Oferta Limitada</x-ui.badge>
                                @endif
                            </div>
                            <span class="text-xs text-ink-subtle">Pago único · acceso de por vida</span>
                        @else
                            <div class="flex items-baseline gap-1.5">
                                <span class="font-serif text-5xl text-ink tracking-tight"
                                    data-plan-price="{{ $slug }}"
                                    data-monthly="{{ $plan['price_monthly_clp'] ?? 0 }}"
                                    data-yearly="{{ $plan['price_yearly_clp'] ?? 0 }}">{{ $formatPrice($plan['price_monthly_clp'] ?? 0) }}</span>
                                <span class="text-sm text-ink-muted" data-plan-period="{{ $slug }}">/ mes</span>
                            </div>
                            <span class="text-xs text-ink-subtle" data-plan-note="{{ $slug }}">Facturación mensual</span>
                        @endif
                    </div>

                    {{-- Limits summary --}}
                    <ul class="flex flex-col gap-3 flex-1 text-sm">
                        @php
                            $creditsLine = ($plan['ai_credits_quota'] ?? null) === null
                                ? 'Créditos IA ilimitados'
                                : number_format($plan['ai_credits_quota'], 0, ',', '.') . ' créditos IA / ' . (($plan['credit_refresh_interval'] ?? '') === 'weekly' ? 'semana' : 'mes');
                            $items = [
                                $formatLimit($plan['max_documents_per_month'] ?? null) . ' documentos/mes',
                                $creditsLine,
                                $formatStorage($plan['max_storage_bytes'] ?? null) . ' de almacenamiento',
                                ...($plan['highlights'] ?? []),
                            ];
                        @endphp
                        @foreach ($items as $index => $item)
                            <li @class(['flex items-start gap-3', 'text-ink' => $index < 3, 'text-ink-muted' => $index >= 3])>
                                <svg class="w-4 h-4 mt-0.5 shrink-0 text-compliance" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                {{ $item }}
                            </li>
                        @endforeach
                    </ul>

                    @if ($isFree)
                        <x-ui.button size="lg" variant="secondary" :href="$planCtaUrl" class="w-full">
                            {{ ($isStaticDemo ?? false) ? 'Probar en Demo' : 'Comenzar gratis' }}
                        </x-ui.button>
                    @elseif ($isLifetime)
                        <x-ui.button size="lg" variant="secondary" :href="$planCtaUrl" class="w-full">
                            {{ ($isStaticDemo ?? false) ? 'Explorar Demo Pro' : 'Obtener acceso Lifetime' }}
                        </x-ui.button>
                    @else
                        <x-ui.button size="lg" :variant="$isPopular ? 'primary' : 'secondary'" :href="$planCtaUrl" class="w-full">
                            {{ ($isStaticDemo ?? false) ? 'Ver Demo Pro' : 'Elegir Pro' }}
                        </x-ui.button>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- How AI credits work --}}
        <x-ui.card padding="md">
            <div class="flex flex-col md:flex-row md:items-start justify-between gap-6 pb-6 mb-6 border-b border-line">
                <div class="max-w-2xl">
                    <h3 class="text-lg mb-1.5">¿Cómo funcionan los Créditos IA en Auditor-IA?</h3>
                    <p class="text-sm text-ink-muted leading-relaxed">Cada análisis consume créditos según la cantidad de texto procesado y el peso del modelo de IA elegido.</p>
                </div>
                <p class="font-mono text-xs text-ink-muted md:text-right shrink-0">((tokens entrada + salida) / 175) × peso</p>
            </div>

            <dl class="grid sm:grid-cols-2 lg:grid-cols-4 gap-x-8 gap-y-6">
                @foreach ($modelTiers as [$name, $weight, $description])
                    <div class="flex flex-col gap-1.5">
                        <dt class="flex items-baseline justify-between gap-2">
                            <span class="text-sm font-semibold text-ink">{{ $name }}</span>
                            <span class="font-mono text-xs text-ink-muted">{{ $weight }}</span>
                        </dt>
                        <dd class="text-sm text-ink-muted leading-relaxed">{{ $description }}</dd>
                    </div>
                @endforeach
            </dl>

            <p class="mt-6 pt-5 border-t border-line text-sm text-ink-muted">
                <strong class="font-semibold text-ink">Renovación automática:</strong> semanal en Free, mensual en Pro y mensual de por vida en Lifetime.
            </p>
        </x-ui.card>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggles = document.querySelectorAll('[data-billing-toggle]');
        const priceEls = document.querySelectorAll('[data-plan-price]');
        const periodEls = document.querySelectorAll('[data-plan-period]');
        const noteEls = document.querySelectorAll('[data-plan-note]');
        const yearlyBadge = document.querySelector('[data-yearly-badge]');
        const monthlyBadge = document.querySelector('[data-monthly-badge]');

        const activeClasses = ['bg-surface', 'text-ink', 'border-line'];
        const inactiveClasses = ['text-ink-muted', 'hover:text-ink', 'border-transparent'];
        const formatClp = (value) => '$' + Number(value).toLocaleString('es-CL');

        const setBilling = (interval) => {
            const isYearly = interval === 'yearly';

            toggles.forEach((btn) => {
                const active = btn.dataset.billingToggle === interval;
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                activeClasses.forEach((c) => btn.classList.toggle(c, active));
                inactiveClasses.forEach((c) => btn.classList.toggle(c, !active));
            });

            priceEls.forEach((el) => {
                el.textContent = formatClp(isYearly ? el.dataset.yearly : el.dataset.monthly);
            });
            periodEls.forEach((el) => {
                el.textContent = isYearly ? '/ año' : '/ mes';
            });
            noteEls.forEach((el) => {
                el.textContent = isYearly ? 'Facturación anual (2 meses gratis)' : 'Facturación mensual';
            });

            yearlyBadge?.classList.toggle('hidden', !isYearly);
            monthlyBadge?.classList.toggle('hidden', isYearly);
        };

        toggles.forEach((btn) => btn.addEventListener('click', () => setBilling(btn.dataset.billingToggle)));
    });
</script>
