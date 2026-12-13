@extends('recording.layout', ['activeNav' => 'context'])

@section('scene')
<div
    x-data="{
        tab: 'discrepancias',
        attached: true,
        selectTab(name) {
            this.tab = name;
        }
    }"
    class="p-8 max-w-6xl mx-auto w-full h-full flex flex-col gap-6"
>
    <header class="flex items-center justify-between border-b border-line pb-4 shrink-0">
        <div>
            <p class="text-xs text-ink-muted mb-1">Auditoría Cruzada Multidocumental · Plan Pro</p>
            <h1 class="text-3xl tracking-tight">Contraste con documento anexo</h1>
        </div>
        <x-ui.badge tone="critical" dot>Delta de riesgo: {{ $contract['annex']['risk_delta'] }}</x-ui.badge>
    </header>

    {{-- Two compared documents --}}
    <div class="grid grid-cols-2 gap-4 shrink-0">
        <div class="p-4 bg-surface border border-line rounded-lg flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-xs text-ink-subtle block">Contrato Principal</span>
                <span class="text-sm font-semibold text-ink truncate block">{{ $contract['filename'] }}</span>
            </div>
            <x-ui.badge tone="neutral">Base</x-ui.badge>
        </div>
        <div class="p-4 bg-accent-soft/60 border border-accent/30 rounded-lg flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-xs text-accent font-medium block">{{ $contract['annex']['relationship'] }}</span>
                <span class="text-sm font-semibold text-ink truncate block">{{ $contract['annex']['filename'] }}</span>
            </div>
            <x-ui.badge tone="compliance">OCR Procesado</x-ui.badge>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex items-center gap-1 border-b border-line shrink-0">
        <button
            type="button"
            data-scene-tab="discrepancias"
            @click="selectTab('discrepancias')"
            :class="tab === 'discrepancias' ? 'border-accent text-accent' : 'border-transparent text-ink-muted'"
            class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px transition-colors"
        >
            Discrepancias detectadas (1)
        </button>
        <button
            type="button"
            data-scene-tab="prevalencia"
            @click="selectTab('prevalencia')"
            :class="tab === 'prevalencia' ? 'border-accent text-accent' : 'border-transparent text-ink-muted'"
            class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px transition-colors"
        >
            Prevalencia jurídica y SLA
        </button>
    </div>

    {{-- Findings --}}
    <div class="flex-1 min-h-0">
        <div x-show="tab === 'discrepancias'" class="grid grid-cols-1 gap-4">
            @foreach ($contract['annex']['findings'] as $finding)
                <div class="p-6 bg-surface border border-line rounded-lg flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-3">
                        <x-ui.badge :tone="$finding['tone']" dot>{{ $finding['type'] }}</x-ui.badge>
                        <span class="font-mono text-xs text-ink-muted">{{ $finding['between'] }}</span>
                    </div>
                    <p class="prose-legal text-ink leading-relaxed">{{ $finding['summary'] }}</p>
                    <div class="p-3.5 rounded-md bg-canvas border border-line text-xs text-ink-muted">
                        <strong class="font-semibold text-ink">Acción sugerida:</strong> {{ $finding['action'] }}
                    </div>
                </div>
            @endforeach
        </div>

        <div x-show="tab === 'prevalencia'" x-cloak class="grid grid-cols-2 gap-5">
            <div class="p-6 bg-surface border border-line rounded-lg flex flex-col gap-2.5">
                <span class="text-xs font-medium text-accent">Prevalencia de cláusulas</span>
                <h2 class="text-xl">Cláusula Novena vs. Anexo § 4.2</h2>
                <p class="text-sm text-ink-muted leading-relaxed">
                    El anexo técnico establece restricción territorial estricta en territorio chileno. Ante silencio del contrato principal sobre orden de prelación, corresponde incorporar una regla expresa de prevalencia del anexo en materia de datos.
                </p>
            </div>
            <div class="p-6 bg-surface border border-line rounded-lg flex flex-col gap-2.5">
                <span class="text-xs font-medium text-compliance">Niveles de servicio (SLA)</span>
                <h2 class="text-xl">Disponibilidad comprometida 99,9%</h2>
                <p class="text-sm text-ink-muted leading-relaxed">
                    El anexo detalla ventanas de mantención programada los domingos entre 02:00 y 05:00 horas, coherente con la Cláusula Primera del contrato principal.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
