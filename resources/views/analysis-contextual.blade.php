@extends('layouts.app')

@section('title', 'Auditoría Contextual Multidocumental - Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-5xl mx-auto w-full">

    @php
        $content = $analysis->content ?? [];
        $supportingDocs = $analysis->supportingDocuments()->with('document')->get();
        $primaryAncillaryDoc = $supportingDocs->first()?->document;
        $pivot = $supportingDocs->first();
        $bonus = $content['bonus_insights'] ?? [];
        $complementaryData = $content['datos_complementarios'] ?? [];
        $contradictions = $content['contradicciones'] ?? [];
        $risks = $content['riesgos_identificados'] ?? [];
        $recommendations = $content['recomendaciones_finales'] ?? [];
    @endphp

    <!-- Top Navigation -->
    <div class="flex items-center justify-between gap-4 pb-4 border-b border-line">
        <div class="flex items-center gap-3 text-sm">
            <a href="{{ route('analysis.show', $document) }}" class="text-ink-muted hover:text-ink transition-colors flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Volver al Análisis Individual
            </a>
            <span class="text-ink-subtle">/</span>
            <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink transition-colors">
                Dashboard
            </a>
        </div>

        <x-ui.badge tone="accent">Auditoría Contextual PRO</x-ui.badge>
    </div>

    <!-- Header Banner: Primary Document vs Ancillary Document -->
    <x-ui.card padding="md" class="flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <div class="flex items-center gap-2 text-xs text-ink-muted">
                <span class="font-medium text-accent">Auditoría Cruzada Multidocumental</span>
                <span class="text-ink-subtle">·</span>
                <span class="font-mono">Versión {{ $analysis->version }}</span>
                <span class="text-ink-subtle">·</span>
                <span>{{ $analysis->created_at->diffForHumans() }}</span>
            </div>

            <h1 class="text-3xl tracking-tight leading-snug">
                Análisis Conjunto: {{ $document->original_filename }}
            </h1>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 bg-canvas border border-line rounded-md flex items-start gap-3">
                <div class="w-8 h-8 rounded-md bg-surface border border-line flex items-center justify-center text-ink-muted shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-xs text-ink-subtle">Documento Principal</span>
                    <span class="text-sm font-semibold text-ink truncate" title="{{ $document->original_filename }}">{{ $document->original_filename }}</span>
                    <span class="text-xs text-ink-muted mt-0.5">{{ $document->document_type?->label() ?? 'Contrato Base' }}</span>
                </div>
            </div>

            <div class="p-4 bg-accent-soft/50 border border-accent/25 rounded-md flex items-start gap-3">
                <div class="w-8 h-8 rounded-md bg-surface border border-accent/25 flex items-center justify-center text-accent shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-xs text-accent font-medium">Documento Anexo / Relacionado</span>
                    <span class="text-sm font-semibold text-ink truncate" title="{{ $primaryAncillaryDoc?->original_filename ?? 'Anexo Adjunto' }}">
                        {{ $primaryAncillaryDoc?->original_filename ?? 'Anexo Adjunto' }}
                    </span>
                    <span class="text-xs text-ink-muted mt-0.5">
                        {{ $pivot?->relationshipLabel() ?? 'Adenda / Modificación' }}
                    </span>
                </div>
            </div>
        </div>

        @if(!empty($content['resumen_integrado']))
            <div class="flex flex-col gap-2 pt-4 border-t border-line">
                <h3 class="text-xs font-semibold text-ink-muted">Resumen Ejecutivo Integrado</h3>
                <p class="prose-legal text-ink leading-relaxed">
                    {{ $content['resumen_integrado'] }}
                </p>
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-line">
            <x-ui.badge tone="neutral">Motor: <span class="font-mono">{{ $analysis->llm_model ?? $analysis->llm_provider }}</span></x-ui.badge>
            <x-ui.badge tone="neutral">Tokens: <span class="font-mono">{{ number_format($analysis->totalTokens()) }}</span></x-ui.badge>
            <x-ui.badge tone="neutral">Tiempo: <span class="font-mono">{{ number_format($analysis->processing_time_ms / 1000, 2) }}s</span></x-ui.badge>
            @if(!empty($content['nivel_confianza']))
                <x-ui.badge tone="compliance">Confianza: {{ strtoupper($content['nivel_confianza']) }}</x-ui.badge>
            @endif
        </div>
    </x-ui.card>

    <!-- BONUS INFORMATION & JURIDICAL INSIGHTS -->
    @if(!empty($bonus))
        <x-ui.card padding="md" class="border-l-2 border-l-accent flex flex-col gap-5">
            <div class="flex items-center justify-between flex-wrap gap-3 pb-4 border-b border-line">
                <div>
                    <h2 class="text-2xl tracking-tight">Bonus Insights Jurídicos Avanzados</h2>
                    <span class="text-xs text-ink-muted">Interpretación cruzada exclusiva para usuarios PRO</span>
                </div>

                @php
                    $riskDelta = strtolower($bonus['variacion_del_riesgo'] ?? 'se_mantiene');
                    $deltaTone = match($riskDelta) {
                        'aumenta' => 'critical',
                        'disminuye' => 'compliance',
                        default => 'neutral',
                    };
                @endphp
                <x-ui.badge :tone="$deltaTone">
                    Delta de Riesgo: {{ strtoupper(str_replace('_', ' ', $riskDelta)) }}
                </x-ui.badge>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-4 bg-canvas border border-line rounded-md flex flex-col gap-2">
                    <div class="text-xs font-semibold text-accent">Prevalencia Jurídica</div>
                    <p class="text-sm text-ink-muted leading-relaxed">
                        {{ $bonus['prevalencia_juridica'] ?? 'No se detectaron conflictos de jerarquía explícitos.' }}
                    </p>
                </div>

                <div class="p-4 bg-canvas border border-line rounded-md flex flex-col gap-2">
                    <div class="text-xs font-semibold text-accent">Vigencia y Representación</div>
                    <p class="text-sm text-ink-muted leading-relaxed">
                        {{ $bonus['vigencia_y_personerias'] ?? 'Sin observaciones sobre poderes o vigencia.' }}
                    </p>
                </div>

                <div class="p-4 bg-canvas border border-line rounded-md flex flex-col gap-2">
                    <div class="text-xs font-semibold text-accent">Impacto en Riesgo Global</div>
                    <p class="text-sm text-ink-muted leading-relaxed">
                        {{ $bonus['justificacion_riesgo'] ?? 'El perfil de riesgo se mantiene dentro de los parámetros del contrato original.' }}
                    </p>
                </div>
            </div>
        </x-ui.card>
    @endif

    <!-- DATOS COMPLEMENTARIOS -->
    <x-ui.card padding="md" class="flex flex-col gap-5">
        <div class="flex items-center justify-between flex-wrap gap-2 pb-4 border-b border-line">
            <h2 class="text-2xl tracking-tight">Datos Complementarios y Modificaciones Detectadas</h2>
            <span class="font-mono text-xs text-ink-muted">Total: {{ count($complementaryData) }}</span>
        </div>

        @if(empty($complementaryData))
            <p class="text-sm text-ink-muted py-4 text-center">
                No se registraron adendas ni modificaciones sustanciales en las cláusulas operativas.
            </p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($complementaryData as $item)
                    @php
                        $impact = strtolower($item['impacto'] ?? 'neutro');
                        $impactTone = match($impact) {
                            'critico' => 'critical',
                            'positivo' => 'compliance',
                            default => 'neutral',
                        };
                    @endphp
                    <div class="p-4 bg-canvas border border-line rounded-md flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-sm font-semibold text-ink">{{ $item['elemento'] ?? 'Cláusula / Modificación' }}</h4>
                            <x-ui.badge :tone="$impactTone" class="capitalize">{{ $impact }}</x-ui.badge>
                        </div>
                        <p class="text-sm text-ink-muted leading-relaxed">
                            {{ $item['detalle'] ?? '' }}
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    <!-- CONTRADICCIONES Y HALLAZGOS CRUZADOS -->
    <x-ui.card padding="md" class="flex flex-col gap-5">
        <div class="flex items-center justify-between flex-wrap gap-2 pb-4 border-b border-line">
            <h2 class="text-2xl tracking-tight">Discrepancias e Inconsistencias entre Documentos</h2>
            <span class="font-mono text-xs text-ink-muted">Detectadas: {{ count($contradictions) }}</span>
        </div>

        @if(empty($contradictions))
            <div class="p-5 bg-compliance-soft border border-compliance/20 rounded-md flex items-center gap-3">
                <svg class="w-5 h-5 text-compliance shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <p class="text-sm text-ink">
                    No se detectaron contradicciones ni incompatibilidades normativas entre el documento principal y el anexo adjunto. Coherencia jurídica verificada.
                </p>
            </div>
        @else
            <div class="flex flex-col gap-4">
                @foreach($contradictions as $con)
                    <div class="p-5 bg-critical-soft/60 border border-critical/25 rounded-md flex flex-col gap-3">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <x-ui.badge tone="critical">Conflicto Detectado</x-ui.badge>
                            @if(!empty($con['documentos_involucrados']))
                                <span class="font-mono text-xs text-ink-muted truncate">
                                    Entre: {{ implode(' ↔ ', (array) $con['documentos_involucrados']) }}
                                </span>
                            @endif
                        </div>
                        <p class="prose-legal text-sm text-ink font-medium leading-relaxed">
                            {{ $con['descripcion'] ?? '' }}
                        </p>
                        @if(!empty($con['recomendacion']))
                            <div class="p-3 bg-surface rounded-md border border-line text-xs text-ink-muted flex items-start gap-2">
                                <span class="font-semibold text-critical shrink-0">Acción sugerida:</span>
                                <span>{{ $con['recomendacion'] }}</span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    <!-- RIESGOS INTEGRADOS Y RECOMENDACIONES -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <x-ui.card padding="md" class="flex flex-col gap-4">
            <h3 class="text-base font-semibold text-ink border-b border-line pb-3">Riesgos Jurídicos Identificados</h3>

            @if(empty($risks))
                <p class="text-sm text-ink-muted">No se identificaron riesgos adicionales de severidad relevante.</p>
            @else
                <div class="flex flex-col gap-3">
                    @foreach($risks as $r)
                        @php
                            $sev = strtolower($r['severidad'] ?? 'media');
                            $sevTone = match($sev) {
                                'alta' => 'critical',
                                'media' => 'risk',
                                default => 'neutral',
                            };
                        @endphp
                        <div class="p-4 bg-canvas border border-line rounded-md flex flex-col gap-2">
                            <div class="flex items-center justify-between gap-2">
                                <x-ui.badge :tone="$sevTone" class="capitalize">Riesgo {{ $sev }}</x-ui.badge>
                                @if(!empty($r['referencia_legal']))
                                    <span class="font-mono text-[11px] text-ink-muted truncate">{{ $r['referencia_legal'] }}</span>
                                @endif
                            </div>
                            <p class="text-sm text-ink leading-relaxed">{{ $r['riesgo'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <x-ui.card padding="md" class="flex flex-col gap-4">
            <h3 class="text-base font-semibold text-ink border-b border-line pb-3">Recomendaciones Integradas</h3>

            @if(empty($recommendations))
                <p class="text-sm text-ink-muted">No hay recomendaciones adicionales registradas.</p>
            @else
                <ol class="flex flex-col gap-3">
                    @foreach($recommendations as $idx => $rec)
                        <li class="p-4 bg-canvas border border-line border-l-2 border-l-accent rounded-md flex flex-col gap-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-sm font-semibold text-ink">
                                    <span class="font-mono text-xs text-ink-subtle mr-1">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}.</span>
                                    {{ $rec['recomendacion'] ?? '' }}
                                </span>
                                <x-ui.badge tone="accent" class="shrink-0 capitalize">{{ $rec['prioridad'] ?? 'Media' }}</x-ui.badge>
                            </div>
                            @if(!empty($rec['justificacion']))
                                <p class="text-xs text-ink-muted leading-relaxed">{{ $rec['justificacion'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-ui.card>
    </div>

</div>
@endsection
