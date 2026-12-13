@extends('demo.layout', ['activeSection' => 'analysis'])

@section('title', 'Detalle de Auditoría (Demo) - Auditor-IA')

@section('content')
@php
    $analysis = $document['analysis'];
    $content = $analysis['content'];
    $totalTokens = (int) ($analysis['input_tokens'] ?? 0) + (int) ($analysis['output_tokens'] ?? 0);

    $providerSlug = strtolower((string) ($analysis['llm_provider'] ?? ''));
    $providerLabel = match(true) {
        str_contains($providerSlug, 'cerebras') => 'Cerebras AI',
        str_contains($providerSlug, 'nvidia') => 'NVIDIA NIM',
        str_contains($providerSlug, 'qwen') => 'Qwen Cloud',
        default => 'Groq Cloud',
    };
@endphp

<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-6xl mx-auto w-full">

    <header class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-line">
        <div class="flex flex-col gap-2 min-w-0">
            <div>
                <a href="{{ route('demo.dashboard') }}" class="inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Volver al Dashboard Demo
                </a>
            </div>
            <h1 class="text-3xl tracking-tight break-words">{{ $document['original_filename'] }}</h1>
            <div class="flex flex-wrap items-center gap-2.5 mt-1">
                <x-ui.badge tone="accent">{{ $content['tipo_documento'] ?? 'Documento Legal' }}</x-ui.badge>
                <span class="text-xs text-ink-muted">Auditado {{ $document['audited_at_human'] }}</span>
                <x-ui.badge tone="neutral">Motor IA: {{ $providerLabel }}</x-ui.badge>
            </div>
        </div>

        <div class="flex items-center gap-3 shrink-0">
            <x-ui.button variant="secondary" :href="route('demo.analysis.clauses', $document['slug'])">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                Ver Cláusulas
            </x-ui.button>
        </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">

        <!-- Left 2 Columns -->
        <div class="lg:col-span-2 flex flex-col gap-8">

            <x-ui.card padding="md" class="flex flex-col gap-4">
                <h2 class="text-2xl tracking-tight">Resumen General</h2>
                <p class="prose-legal text-ink leading-relaxed">
                    {{ $content['resumen_general'] ?? 'No se generó resumen.' }}
                </p>
            </x-ui.card>

            <x-ui.card padding="md" class="flex flex-col gap-5">
                <div class="border-b border-line pb-4">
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
                                $severity = strtolower((string) ($r['severidad'] ?? 'baja'));
                                $sevTone = match($severity) {
                                    'alta' => 'critical',
                                    'media' => 'risk',
                                    default => 'neutral',
                                };
                            @endphp
                            <div class="p-5 bg-canvas border border-line rounded-md flex flex-col gap-2.5">
                                <div class="flex items-start justify-between gap-4 flex-wrap">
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

            <x-ui.card padding="md" class="flex flex-col gap-5">
                <div class="border-b border-line pb-4">
                    <h2 class="text-2xl tracking-tight">Cláusulas Clave Analizadas</h2>
                </div>

                @if(empty($content['clausulas_principales']))
                    <p class="py-6 text-center text-sm text-ink-muted">No se desglosaron cláusulas.</p>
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

            <x-ui.card padding="sm" class="flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2 border-b border-line pb-3">
                    <h3 class="text-sm font-semibold text-ink">Inferencia y Motor IA</h3>
                    <x-ui.badge tone="neutral">{{ $providerLabel }}</x-ui.badge>
                </div>

                <dl class="grid grid-cols-2 gap-3.5 text-xs">
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-ink-subtle">Proveedor</dt>
                        <dd class="font-mono text-ink font-medium">{{ $analysis['llm_provider'] }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-ink-subtle">Modelo</dt>
                        <dd class="font-mono text-ink font-medium truncate" title="{{ $analysis['llm_model'] }}">{{ $analysis['llm_model'] }}</dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-ink-subtle">Respuesta</dt>
                        <dd class="font-mono text-ink font-medium">{{ number_format($analysis['processing_time_ms'] / 1000, 2) }} s</dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-ink-subtle">Tokens Demo</dt>
                        <dd class="font-mono text-ink font-medium">{{ number_format($totalTokens, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            @if(!empty($content['requiere_abogado']))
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

            <x-ui.card padding="sm" class="flex flex-col gap-4">
                <h3 class="text-sm font-semibold text-ink border-b border-line pb-2.5">Acciones Sugeridas</h3>
                @if(empty($content['recomendaciones']))
                    <span class="text-xs text-ink-subtle">Sin recomendaciones</span>
                @else
                    <ol class="flex flex-col gap-3">
                        @foreach($content['recomendaciones'] as $idx => $rec)
                            @php
                                $priority = strtolower((string) ($rec['prioridad'] ?? 'baja'));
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

</div>
@endsection
