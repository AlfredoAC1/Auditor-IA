@extends('recording.layout', ['activeNav' => 'audit'])

@section('scene')
@php
    $riskClauses = array_values(array_filter($contract['clauses'], fn ($c) => $c['risk'] !== null));
@endphp

<div
    x-data="{
        selectedId: '{{ $riskClauses[0]['id'] }}',
        selectClause(id) {
            this.selectedId = id;
        }
    }"
    class="p-8 max-w-6xl mx-auto w-full h-full flex flex-col gap-6"
>
    <header class="flex items-center justify-between border-b border-line pb-4 shrink-0">
        <div>
            <div class="flex items-center gap-2.5 mb-1">
                <x-ui.badge tone="accent">{{ $contract['document_type'] }}</x-ui.badge>
                <span class="font-mono text-xs text-ink-muted">{{ $contract['latency'] }} · {{ $contract['tokens'] }} tokens</span>
            </div>
            <h1 class="text-2xl tracking-tight">{{ $contract['filename'] }}</h1>
        </div>
        <x-ui.badge tone="critical" dot>{{ count($riskClauses) }} cláusulas con riesgo</x-ui.badge>
    </header>

    <div class="grid grid-cols-[1.15fr_0.85fr] gap-5 flex-1 min-h-0">
        {{-- Left: contract clauses with editorial risk highlights --}}
        <div class="bg-surface border border-line rounded-lg p-5 flex flex-col gap-3.5 overflow-hidden">
            <div class="flex items-center justify-between border-b border-line pb-2.5">
                <span class="text-xs font-medium text-ink-muted">Texto extraído del contrato</span>
                <span class="font-mono text-[11px] text-ink-subtle">Haga clic en una cláusula</span>
            </div>

            <div class="flex flex-col gap-2.5 text-[13px] leading-snug">
                @foreach ($contract['clauses'] as $clause)
                    @php $risk = $clause['risk']; @endphp
                    @if ($risk)
                        <button
                            type="button"
                            data-scene-clause="{{ $clause['id'] }}"
                            @click="selectClause('{{ $clause['id'] }}')"
                            :class="selectedId === '{{ $clause['id'] }}'
                                ? 'bg-risk-soft border-l-2 border-l-risk border-risk/30'
                                : 'bg-canvas border-line hover:bg-subtle'"
                            class="text-left px-3.5 py-2.5 rounded-md border transition-colors"
                        >
                            <div class="flex items-center justify-between gap-2 mb-0.5">
                                <span class="font-semibold text-ink">Cláusula {{ $clause['number'] }}. {{ $clause['title'] }}</span>
                                <x-ui.badge :tone="$risk['severity'] === 'alta' ? 'critical' : 'risk'">
                                    Severidad {{ $risk['severity'] }}
                                </x-ui.badge>
                            </div>
                            <p class="text-ink-muted">{{ $clause['text'] }}</p>
                        </button>
                    @else
                        <div class="px-3.5 py-1.5 text-ink-muted">
                            <span class="font-semibold text-ink">Cláusula {{ $clause['number'] }}. {{ $clause['title'] }}.</span>
                            {{ $clause['text'] }}
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Right: legal risk detail inspector --}}
        <div class="bg-surface border border-line rounded-lg p-7 flex flex-col justify-between gap-6">
            <div class="flex flex-col gap-5">
                <div class="border-b border-line pb-3 flex items-center justify-between">
                    <span class="text-xs font-medium text-ink-muted">Dictamen por cláusula</span>
                    <span class="font-mono text-xs text-accent">Legislación chilena</span>
                </div>

                @foreach ($riskClauses as $clause)
                    @php $risk = $clause['risk']; @endphp
                    <div x-show="selectedId === '{{ $clause['id'] }}'" @if ($loop->index !== 0) x-cloak @endif class="flex flex-col gap-4">
                        <div class="flex items-center justify-between gap-2">
                            <x-ui.badge :tone="$risk['severity'] === 'alta' ? 'critical' : 'risk'" dot>
                                Riesgo {{ $risk['severity'] }}
                            </x-ui.badge>
                            <span class="font-mono text-xs text-ink-muted">Cláusula {{ $clause['number'] }}</span>
                        </div>

                        <h2 class="text-2xl leading-snug">{{ $risk['title'] }}</h2>

                        <p class="text-sm text-ink-muted leading-relaxed">{{ $risk['explanation'] }}</p>

                        <div class="p-4 rounded-md bg-canvas border border-line flex flex-col gap-1">
                            <span class="text-xs font-medium text-ink-subtle">Normativa citada</span>
                            <span class="font-mono text-xs font-medium text-ink">{{ $risk['citation'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4 border-t border-line flex flex-col gap-2">
                <span class="text-xs font-medium text-ink-subtle">Partes identificadas</span>
                @foreach ($contract['parties'] as $party)
                    <span class="text-xs text-ink-muted font-mono">{{ $party }}</span>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
