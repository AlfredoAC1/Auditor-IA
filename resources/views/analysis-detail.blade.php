@extends('layouts.app')

@section('title', 'Detalle de Auditoría - Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-6xl mx-auto w-full">

    @if(!$analysis)
        <div class="flex-1 flex flex-col items-center justify-center text-center gap-5 max-w-lg mx-auto w-full min-h-[75vh]">
            <div class="w-14 h-14 rounded-lg bg-surface border border-line flex items-center justify-center text-ink-muted">
                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div class="flex flex-col gap-2">
                <h1 class="text-2xl tracking-tight">Análisis no disponible</h1>
                @if($document->status->value === 'processing')
                    <p class="text-sm text-ink-muted leading-relaxed">
                        Este documento se está analizando actualmente. Por favor, recarga la página en unos segundos.
                    </p>
                @elseif($document->status->value === 'failed')
                    <p class="text-sm text-critical leading-relaxed">
                        El procesamiento de este documento falló: {{ $document->metadata['last_error'] ?? 'Error desconocido' }}
                    </p>
                @else
                    <p class="text-sm text-ink-muted leading-relaxed">
                        No hay análisis completados para este documento. Sube un archivo en tu Dashboard para generar el reporte.
                    </p>
                @endif
            </div>
            <x-ui.button :href="route('dashboard')" class="mt-2">Ir al Dashboard</x-ui.button>
        </div>
    @else
        @php
            $content = $analysis->content;
            $providerSlug = strtolower($analysis->llm_provider ?? '');
            $providerLabel = match(true) {
                str_contains($providerSlug, 'cerebras') => 'Cerebras AI',
                str_contains($providerSlug, 'nvidia') => 'NVIDIA NIM',
                str_contains($providerSlug, 'qwen') => 'Qwen Cloud',
                str_contains($providerSlug, 'deepseek') => 'DeepSeek',
                str_contains($providerSlug, 'azure') => 'Azure OpenAI',
                default => 'Groq Cloud',
            };
        @endphp

        <header class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-line">
            <div class="flex flex-col gap-2 min-w-0">
                <div>
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        Volver
                    </a>
                </div>
                <h1 class="text-3xl tracking-tight break-words">{{ $document->original_filename }}</h1>
                <div class="flex flex-wrap items-center gap-2.5 mt-1">
                    <x-ui.badge tone="accent">{{ $content['tipo_documento'] ?? 'Documento Legal' }}</x-ui.badge>
                    <span class="text-xs text-ink-muted">Auditado {{ $analysis->created_at->diffForHumans() }}</span>
                    <x-ui.badge tone="neutral">Motor IA: {{ $providerLabel }}</x-ui.badge>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <x-ui.button variant="secondary" :href="route('analysis.clauses', $document->id)">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    Ver Cláusulas
                </x-ui.button>

                <form action="{{ route('dashboard.documents.destroy', $document->id) }}" method="POST" onsubmit="return confirm('¿Estás seguro de eliminar este documento y su análisis en cascada? Esta acción no se puede deshacer.');">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger" class="cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Eliminar Documento
                    </x-ui.button>
                </form>
            </div>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">

            <!-- Left 2 Columns -->
            <div class="lg:col-span-2 flex flex-col gap-8">

                <!-- Resumen General -->
                <x-ui.card padding="md" class="flex flex-col gap-4">
                    <h2 class="text-2xl tracking-tight">Resumen General</h2>
                    <p class="prose-legal text-ink leading-relaxed">
                        {{ $content['resumen_general'] ?? 'No se generó resumen.' }}
                    </p>
                </x-ui.card>

                <!-- Riesgos Identificados -->
                <x-ui.card padding="md" class="flex flex-col gap-5">
                    <div class="flex items-center justify-between border-b border-line pb-4">
                        <h2 class="text-2xl tracking-tight">
                            Riesgos Detectados ({{ is_array($content['riesgos_identificados'] ?? null) ? count($content['riesgos_identificados']) : 0 }})
                        </h2>
                    </div>

                    @if(empty($content['riesgos_identificados']))
                        <p class="py-6 text-center text-sm text-ink-muted">
                            No se detectaron riesgos de severidad en el documento.
                        </p>
                    @else
                        <div class="flex flex-col gap-4">
                            @foreach($content['riesgos_identificados'] as $r)
                                @php
                                    $severity = strtolower($r['severidad'] ?? 'baja');
                                    $sevTone = match($severity) {
                                        'alta' => 'critical',
                                        'media' => 'risk',
                                        default => 'neutral',
                                    };
                                @endphp
                                <div class="p-5 bg-canvas border border-line rounded-md flex flex-col gap-2.5">
                                    <div class="flex items-start justify-between gap-4">
                                        <h3 class="text-[15px] font-semibold text-ink">{{ $r['riesgo'] ?? 'Riesgo indefinido' }}</h3>
                                        <x-ui.badge :tone="$sevTone" class="shrink-0">Severidad {{ $severity }}</x-ui.badge>
                                    </div>
                                    <p class="prose-legal text-sm text-ink-muted leading-relaxed">{{ $r['explicacion'] ?? '' }}</p>
                                    @if(!empty($r['referencia_legal']))
                                        <div class="mt-1 flex items-center gap-2 font-mono text-xs text-ink-muted bg-surface px-3 py-2 rounded border border-line">
                                            <svg class="w-3.5 h-3.5 text-accent shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253" />
                                            </svg>
                                            <span>Normativa Chilena: {{ $r['referencia_legal'] }}</span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>

                <!-- Cláusulas Principales -->
                <x-ui.card padding="md" class="flex flex-col gap-5">
                    <div class="border-b border-line pb-4">
                        <h2 class="text-2xl tracking-tight">Cláusulas Clave Analizadas</h2>
                    </div>

                    @if(empty($content['clausulas_principales']))
                        <p class="py-6 text-center text-sm text-ink-muted">
                            No se desglosaron cláusulas.
                        </p>
                    @else
                        <div class="flex flex-col gap-4">
                            @foreach($content['clausulas_principales'] as $c)
                                <div class="p-5 bg-canvas border border-line rounded-md flex flex-col gap-2">
                                    <div class="flex items-baseline gap-2.5">
                                        @if(!empty($c['numero']))
                                            <span class="font-mono text-xs text-accent font-medium">{{ $c['numero'] }}</span>
                                        @endif
                                        <h3 class="text-[15px] font-semibold text-ink">{{ $c['titulo'] ?? 'Cláusula' }}</h3>
                                    </div>
                                    <p class="prose-legal text-sm text-ink-muted leading-relaxed">{{ $c['explicacion'] ?? '' }}</p>
                                    @if(!empty($c['implicacion_legal']))
                                        <p class="text-xs text-ink-muted mt-1 pt-2 border-t border-line">
                                            <strong class="font-semibold text-ink">Impacto Legal:</strong> {{ $c['implicacion_legal'] }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>
            </div>

            <!-- Right Column -->
            <div class="flex flex-col gap-6">

                <!-- Inferencia y Motor IA -->
                <x-ui.card padding="sm" class="flex flex-col gap-4">
                    <div class="flex items-center justify-between border-b border-line pb-3">
                        <h3 class="text-sm font-semibold text-ink">Inferencia y Motor IA</h3>
                        <x-ui.badge tone="neutral">{{ $providerLabel }}</x-ui.badge>
                    </div>

                    <dl class="grid grid-cols-2 gap-3.5 text-xs">
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-ink-subtle">Proveedor</dt>
                            <dd class="font-mono text-ink font-medium">{{ $analysis->llm_provider }}</dd>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-ink-subtle">Modelo</dt>
                            <dd class="font-mono text-ink font-medium truncate" title="{{ $analysis->llm_model }}">{{ $analysis->llm_model }}</dd>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-ink-subtle">Respuesta</dt>
                            <dd class="font-mono text-ink font-medium">{{ number_format($analysis->processing_time_ms / 1000, 2) }} s</dd>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-ink-subtle">Tokens Consumidos</dt>
                            <dd class="font-mono text-ink font-medium">{{ number_format($analysis->totalTokens(), 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                </x-ui.card>

                <!-- Diagnóstico & Abogado -->
                @if(isset($content['requiere_abogado']) && $content['requiere_abogado'])
                    <div class="bg-risk-soft border border-risk/25 rounded-lg p-5 flex flex-col gap-2.5">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-risk shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <h3 class="text-sm font-semibold text-ink">Recomendación Legal</h3>
                        </div>
                        <p class="text-xs text-ink-muted leading-relaxed">
                            Este documento contiene cláusulas de riesgo o compromisos significativos según la legislación chilena. Se recomienda encarecidamente consultar a un abogado calificado antes de firmar.
                        </p>
                    </div>
                @endif

                <!-- Partes Involucradas -->
                <x-ui.card padding="sm" class="flex flex-col gap-3.5">
                    <h3 class="text-sm font-semibold text-ink border-b border-line pb-2.5">Partes Identificadas</h3>
                    @if(empty($content['partes_involucradas']))
                        <span class="text-xs text-ink-subtle">No identificadas</span>
                    @else
                        <ul class="flex flex-col gap-2">
                            @foreach($content['partes_involucradas'] as $p)
                                <li class="text-xs text-ink flex items-center gap-2.5 px-3 py-2 rounded-md bg-canvas border border-line">
                                    <span class="w-1.5 h-1.5 rounded-full bg-accent shrink-0"></span>
                                    <span>{{ $p }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>

                <!-- Acciones Sugeridas -->
                <x-ui.card padding="sm" class="flex flex-col gap-4">
                    <h3 class="text-sm font-semibold text-ink border-b border-line pb-2.5">Acciones Sugeridas</h3>
                    @if(empty($content['recomendaciones']))
                        <span class="text-xs text-ink-subtle">Sin recomendaciones</span>
                    @else
                        <ol class="flex flex-col gap-3">
                            @foreach($content['recomendaciones'] as $idx => $rec)
                                @php
                                    $priority = strtolower($rec['prioridad'] ?? 'baja');
                                    $prioTone = match($priority) {
                                        'alta' => 'critical',
                                        'media' => 'risk',
                                        default => 'neutral',
                                    };
                                @endphp
                                <li class="flex flex-col gap-1.5 p-3.5 rounded-md bg-canvas border border-line border-l-2 border-l-accent">
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="text-xs font-semibold text-ink">
                                            <span class="font-mono text-ink-subtle mr-1">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}.</span>
                                            {{ $rec['recomendacion'] ?? 'Recomendación' }}
                                        </span>
                                        <x-ui.badge :tone="$prioTone" class="shrink-0 capitalize">{{ $priority }}</x-ui.badge>
                                    </div>
                                    @if(!empty($rec['justificacion']))
                                        <p class="text-xs text-ink-muted leading-relaxed">{{ $rec['justificacion'] }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </x-ui.card>

                <!-- Marco Legal Chileno Aplicable -->
                <x-ui.card padding="sm" class="flex flex-col gap-3.5">
                    <h3 class="text-sm font-semibold text-ink border-b border-line pb-2.5">Marco Legal Aplicable</h3>
                    @if(empty($content['leyes_aplicables']))
                        <span class="text-xs text-ink-subtle">No declaradas</span>
                    @else
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($content['leyes_aplicables'] as $ley)
                                <span class="px-2.5 py-1 rounded-md bg-canvas border border-line font-mono text-[11px] text-ink-muted">
                                    {{ $ley }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>
            </div>
        </div>

        {{-- ANCILLARY / SUPPORTING DOCUMENTS SECTION --}}
        @php
            $isPro = auth()->user()?->hasProAccess() ?? false;
            $contextualAnalysis = \App\Models\DocumentAnalysis::query()
                ->where('document_id', $document->id)
                ->where('analysis_type', \App\Enums\AnalysisType::ContextualSummary)
                ->where('status', \App\Enums\DocumentStatus::Processed)
                ->orderByDesc('created_at')
                ->first();
            $supportingDocs = $analysis ? $analysis->supportingDocuments()->with('document')->get() : collect();
        @endphp

        <x-ui.card id="supporting-docs-section" padding="md" class="flex flex-col gap-6">
            <div class="flex items-center justify-between flex-wrap gap-4 pb-4 border-b border-line">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-md bg-subtle border border-line flex items-center justify-center text-accent shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <div class="flex items-center gap-2">
                            <h2 class="text-xl tracking-tight">Documentos Anexos y Auditoría Contextual</h2>
                            <x-ui.badge tone="accent">PRO</x-ui.badge>
                        </div>
                        <p class="text-xs text-ink-muted">
                            Audita adendas, contratos marco y anexos junto al documento principal sin volver a procesar el archivo original.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 flex-wrap">
                    @if($contextualAnalysis)
                        <x-ui.button :href="route('analysis.contextual.show', ['document' => $document->id, 'analysis' => $contextualAnalysis->id])">
                            Ver Análisis Contextual con Bonus Insights
                        </x-ui.button>
                    @endif

                    @if($isPro)
                        <x-ui.button id="btn-attach-doc" variant="secondary" onclick="openAttachModal()" class="cursor-pointer">
                            <svg class="w-4 h-4 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            Adjuntar Documento Anexo
                        </x-ui.button>
                    @endif
                </div>
            </div>

            @if(! $isPro)
                <div class="p-6 rounded-lg bg-canvas border border-line flex flex-col sm:flex-row items-center justify-between gap-5">
                    <div class="flex items-center gap-4">
                        <div class="w-11 h-11 rounded-md bg-subtle border border-line flex items-center justify-center text-accent shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-semibold text-ink">Función Exclusiva del Plan PRO</h3>
                                <x-ui.badge tone="neutral">Bloqueado</x-ui.badge>
                            </div>
                            <p class="text-xs text-ink-muted leading-relaxed max-w-xl">
                                Agrega adendas, contratos marco, garantías o poderes notariales para realizar una auditoría jurídica cruzada con detección de discrepancias, cláusulas modificadas y bonus insights legales.
                            </p>
                        </div>
                    </div>
                    <x-ui.button :href="route('landing') . '#planes'" class="shrink-0">
                        Actualizar a PRO
                    </x-ui.button>
                </div>
            @else
                <div id="supporting-docs-list" class="flex flex-col gap-3">
                    @if($supportingDocs->isEmpty())
                        <div id="empty-state" class="text-center py-8 px-4 text-ink-subtle text-sm flex flex-col items-center gap-2 bg-canvas rounded-md border border-dashed border-line">
                            <svg class="w-7 h-7 text-ink-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                            <span>Sin documentos anexos adjuntos aún. Haz clic en "Adjuntar Documento Anexo" para cargar una adenda o contrato relacionado.</span>
                        </div>
                    @else
                        @foreach($supportingDocs as $pivot)
                            <div class="supporting-doc-item flex items-center justify-between gap-3 p-4 rounded-md bg-canvas border border-line" data-pivot-id="{{ $pivot->id }}" data-document-id="{{ $pivot->document_id }}">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-md bg-surface border border-line flex items-center justify-center shrink-0 text-accent">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <div class="flex flex-col gap-1 min-w-0">
                                        <span class="text-sm font-medium text-ink truncate">{{ $pivot->document?->original_filename ?? 'Documento Anexo' }}</span>
                                        <div class="flex items-center gap-2 flex-wrap">
                                            @if($pivot->relationship_type)
                                                <x-ui.badge tone="accent">{{ $pivot->relationshipLabel() }}</x-ui.badge>
                                            @endif
                                            @if(isset($pivot->document?->metadata['parsed_compact_content']))
                                                <x-ui.badge tone="compliance">OCR Procesado</x-ui.badge>
                                            @else
                                                <x-ui.badge tone="risk">En procesamiento</x-ui.badge>
                                            @endif
                                        </div>
                                        @if($pivot->notes)
                                            <span class="text-xs text-ink-muted truncate">{{ $pivot->notes }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 shrink-0">
                                    @if($contextualAnalysis)
                                        <x-ui.button size="sm" variant="secondary" :href="route('analysis.contextual.show', ['document' => $document->id, 'analysis' => $contextualAnalysis->id])">
                                            Ver en Análisis Contextual
                                        </x-ui.button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            @endif
        </x-ui.card>

        {{-- ATTACH ANCILLARY DOCUMENT MODAL --}}
        @if($isPro)
            <div id="attach-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-ink/40 p-4" role="dialog" aria-modal="true">
                <div class="w-full max-w-xl bg-surface border border-line rounded-lg p-6 flex flex-col gap-5 shadow-hairline">
                    <div class="flex items-center justify-between pb-3 border-b border-line">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-md bg-subtle border border-line flex items-center justify-center text-accent">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                </svg>
                            </div>
                            <h3 class="text-base font-semibold text-ink">Adjuntar Documento Anexo</h3>
                        </div>
                        <button type="button" onclick="closeAttachModal()" class="p-1 rounded-md text-ink-muted hover:text-ink hover:bg-subtle transition-colors cursor-pointer" aria-label="Cerrar modal">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form id="attach-form" onsubmit="submitAttachForm(event)" enctype="multipart/form-data">
                        @csrf
                        <div class="flex flex-col gap-4">
                            <div class="flex flex-col gap-1.5">
                                <label class="text-sm font-medium text-ink">Archivo Anexo <span class="text-critical">*</span></label>

                                <div
                                    id="dropzone-container"
                                    class="border border-dashed border-line-strong hover:border-accent rounded-lg p-6 text-center transition-colors bg-canvas cursor-pointer flex flex-col items-center justify-center gap-3 group"
                                    onclick="document.getElementById('ancillary-file-input').click()"
                                    ondragover="handleDragOver(event)"
                                    ondragleave="handleDragLeave(event)"
                                    ondrop="handleDrop(event)"
                                >
                                    <input
                                        type="file"
                                        id="ancillary-file-input"
                                        name="file"
                                        class="hidden"
                                        accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                        onchange="handleFileSelected(this)"
                                        required
                                    >

                                    <div class="w-11 h-11 rounded-md bg-surface border border-line flex items-center justify-center text-accent">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                        </svg>
                                    </div>

                                    <div id="dropzone-prompt" class="flex flex-col gap-1">
                                        <span class="text-sm font-medium text-ink">Arrastra tu documento anexo aquí o haz clic para explorar</span>
                                        <span class="font-mono text-[11px] text-ink-subtle">Formatos admitidos: PDF o Word (.docx) — Máx. 50 MB</span>
                                    </div>

                                    <div id="file-info" class="hidden items-center gap-2 px-3 py-1.5 rounded-md bg-accent-soft border border-accent/20 text-accent text-xs font-medium">
                                        <span id="file-name" class="truncate max-w-xs">archivo.pdf</span>
                                        <span id="file-size" class="text-ink-muted font-mono text-[11px]">(0 MB)</span>
                                        <button type="button" onclick="clearSelectedFile(event)" class="text-critical hover:text-critical/80 ml-1 p-0.5">✕</button>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="attach-relationship" class="text-sm font-medium text-ink">Tipo de Relación Contractual</label>
                                <select id="attach-relationship" name="relationship_type" class="w-full h-10 bg-surface border border-line-strong rounded-md px-3 text-sm text-ink focus:border-accent focus:outline-none transition-colors">
                                    <option value="amendment">Adenda / Modificación Contractual</option>
                                    <option value="framework">Contrato Marco / Acuerdo Vinculante</option>
                                    <option value="guarantee">Garantía / Fianza / Pagaré</option>
                                    <option value="power_of_attorney">Poder Notarial / Mandato</option>
                                    <option value="technical_annex">Anexo Técnico / Operativo</option>
                                    <option value="settlement">Finiquito / Acta de Término</option>
                                    <option value="complementary">Documento Complementario General</option>
                                </select>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="attach-notes" class="text-sm font-medium text-ink">Notas u Observaciones <span class="text-ink-subtle font-normal">(opcional)</span></label>
                                <textarea
                                    id="attach-notes"
                                    name="notes"
                                    rows="2"
                                    maxlength="1000"
                                    placeholder="Indica aspectos clave a auditar en conjunto con este documento..."
                                    class="w-full bg-surface border border-line-strong rounded-md px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none transition-colors resize-none"
                                ></textarea>
                            </div>

                            <div id="attach-progress" class="hidden flex-col gap-2.5 p-3.5 bg-accent-soft/60 border border-accent/20 rounded-md">
                                <div class="flex items-center justify-between text-xs font-medium text-ink">
                                    <span id="attach-progress-text" class="flex items-center gap-2">
                                        <svg class="w-4 h-4 animate-spin text-accent" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                                        Subiendo documento anexo...
                                    </span>
                                    <span id="attach-progress-pct" class="font-mono text-[11px] text-accent">Procesando</span>
                                </div>
                                <div class="w-full bg-subtle rounded-full h-1.5 overflow-hidden">
                                    <div id="attach-progress-bar" class="bg-accent h-1.5 rounded-full w-1/3"></div>
                                </div>
                            </div>

                            <div id="attach-error" class="hidden text-xs text-critical bg-critical-soft border border-critical/25 rounded-md px-3.5 py-2.5"></div>

                            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-line">
                                <x-ui.button variant="ghost" onclick="closeAttachModal()" class="cursor-pointer">
                                    Cancelar
                                </x-ui.button>
                                <x-ui.button type="submit" id="attach-submit-btn" class="cursor-pointer">
                                    Subir y Auditar Anexo
                                </x-ui.button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

    @endif

</div>

<x-ancillary-tutorial-guide />

@push('scripts')
<script>
    const ANALYSIS_ID = '{{ $analysis?->id }}';
    const UPLOAD_URL  = '{{ route("analysis.ancillary.upload", $analysis ?? "0") }}';

    function openAttachModal() {
        const modal = document.getElementById('attach-modal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.getElementById('attach-error')?.classList.add('hidden');
    }

    function closeAttachModal() {
        const modal = document.getElementById('attach-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function handleDragOver(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('dropzone-container')?.classList.add('border-accent', 'bg-accent-soft/40');
    }

    function handleDragLeave(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('dropzone-container')?.classList.remove('border-accent', 'bg-accent-soft/40');
    }

    function handleDrop(e) {
        e.preventDefault();
        e.stopPropagation();
        const dropzone = document.getElementById('dropzone-container');
        dropzone?.classList.remove('border-accent', 'bg-accent-soft/40');

        if (e.dataTransfer?.files && e.dataTransfer.files.length > 0) {
            const input = document.getElementById('ancillary-file-input');
            input.files = e.dataTransfer.files;
            handleFileSelected(input);
        }
    }

    function handleFileSelected(input) {
        if (!input.files || input.files.length === 0) return;
        const file = input.files[0];
        const sizeMb = (file.size / (1024 * 1024)).toFixed(2);

        document.getElementById('dropzone-prompt')?.classList.add('hidden');
        const fileInfo = document.getElementById('file-info');
        if (fileInfo) {
            fileInfo.classList.remove('hidden');
            fileInfo.classList.add('flex');
            document.getElementById('file-name').textContent = file.name;
            document.getElementById('file-size').textContent = `(${sizeMb} MB)`;
        }
    }

    function clearSelectedFile(e) {
        e.stopPropagation();
        const input = document.getElementById('ancillary-file-input');
        if (input) input.value = '';
        const fileInfo = document.getElementById('file-info');
        fileInfo?.classList.add('hidden');
        fileInfo?.classList.remove('flex');
        document.getElementById('dropzone-prompt')?.classList.remove('hidden');
    }

    async function submitAttachForm(event) {
        event.preventDefault();
        const btn = document.getElementById('attach-submit-btn');
        const errEl = document.getElementById('attach-error');
        const progressBox = document.getElementById('attach-progress');
        const progressText = document.getElementById('attach-progress-text');
        const form = document.getElementById('attach-form');

        btn.disabled = true;
        errEl.classList.add('hidden');
        progressBox.classList.remove('hidden');
        progressBox.classList.add('flex');

        const formData = new FormData(form);

        try {
            const res = await fetch(UPLOAD_URL, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: formData,
            });

            const data = await res.json();

            if (!res.ok) {
                progressBox.classList.add('hidden');
                progressBox.classList.remove('flex');
                errEl.textContent = data.message ?? 'Error al subir el documento anexo.';
                errEl.classList.remove('hidden');
                btn.disabled = false;
                return;
            }

            progressText.innerHTML = '<svg class="w-4 h-4 animate-spin text-accent" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg> Extrayendo texto y procesando auditoría contextual...';
            pollStatus(data.status_url);
        } catch (e) {
            progressBox.classList.add('hidden');
            progressBox.classList.remove('flex');
            errEl.textContent = 'Error de conexión. Intente nuevamente.';
            errEl.classList.remove('hidden');
            btn.disabled = false;
        }
    }

    function pollStatus(statusUrl) {
        const interval = setInterval(async () => {
            try {
                const res = await fetch(statusUrl, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();

                if (data.status === 'processed' && data.analysis_url) {
                    clearInterval(interval);
                    document.getElementById('attach-progress-text').textContent = '¡Auditoría completada! Redirigiendo...';
                    window.location.href = data.analysis_url;
                } else if (data.status === 'failed') {
                    clearInterval(interval);
                    document.getElementById('attach-progress').classList.add('hidden');
                    const errEl = document.getElementById('attach-error');
                    errEl.textContent = 'El procesamiento del anexo falló: ' + (data.error ?? 'Error desconocido.');
                    errEl.classList.remove('hidden');
                    document.getElementById('attach-submit-btn').disabled = false;
                }
            } catch (e) {
                // Continue polling
            }
        }, 2500);
    }
</script>
@endpush

@endsection
