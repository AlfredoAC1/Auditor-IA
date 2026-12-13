@extends('layouts.app')

@section('title', 'Detalle de Análisis #' . substr($analysis->id, 0, 8) . ' - Admin Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-5xl mx-auto w-full">

    <header class="flex flex-col gap-1 pb-5 border-b border-line">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('admin.analyses.index') }}" class="text-ink-muted hover:text-ink transition-colors">&larr; Auditoría de Análisis</a>
            <span class="text-ink-subtle">/</span>
            <span class="text-ink-muted">Detalle</span>
        </div>
        <h1 class="text-3xl tracking-tight">Inspección de Análisis</h1>
        <p class="font-mono text-xs text-ink-muted">ID: {{ $analysis->id }} · Versión: {{ $analysis->version }}</p>
    </header>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <x-ui.card padding="sm" class="flex flex-col gap-1">
            <span class="text-xs text-ink-muted">Documento</span>
            <span class="font-medium text-ink text-sm truncate" title="{{ $analysis->document?->original_filename }}">
                {{ $analysis->document?->original_filename ?? '—' }}
            </span>
        </x-ui.card>

        <x-ui.card padding="sm" class="flex flex-col gap-1">
            <span class="text-xs text-ink-muted">Tipo de Análisis</span>
            <span class="font-medium text-ink text-sm">{{ $analysis->analysis_type->label() }}</span>
        </x-ui.card>

        <x-ui.card padding="sm" class="flex flex-col gap-1">
            <span class="text-xs text-ink-muted">Modelo LLM</span>
            <span class="font-mono font-medium text-ink text-xs truncate">
                {{ $analysis->llm_model }} ({{ $analysis->llm_provider }})
            </span>
        </x-ui.card>

        <x-ui.card padding="sm" class="flex flex-col gap-1">
            <span class="text-xs text-ink-muted">Tokens Consumidos</span>
            <span class="font-mono font-medium text-ink text-xs">
                {{ number_format($analysis->totalTokens()) }} (In: {{ number_format($analysis->input_tokens) }} / Out: {{ number_format($analysis->output_tokens) }})
            </span>
        </x-ui.card>
    </div>

    <x-ui.card padding="md" class="flex flex-col gap-4">
        <h2 class="text-xl tracking-tight border-b border-line pb-3">Trazabilidad Técnica</h2>
        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
            <div>
                <dt class="text-xs text-ink-subtle">Organización</dt>
                <dd class="font-medium text-ink">{{ $analysis->organization?->name }} <span class="font-mono text-xs text-ink-muted">(ID: {{ $analysis->organization_id }})</span></dd>
            </div>
            <div>
                <dt class="text-xs text-ink-subtle">Solicitado por</dt>
                <dd class="font-medium text-ink">{{ $analysis->requester?->name ?? 'Sistema' }} <span class="text-xs text-ink-muted">({{ $analysis->requester?->email }})</span></dd>
            </div>
            <div>
                <dt class="text-xs text-ink-subtle">Tiempo de Ejecución</dt>
                <dd class="font-mono text-sm font-medium text-ink">{{ $analysis->processing_time_ms ? number_format($analysis->processing_time_ms / 1000, 2) . ' segundos' : '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-ink-subtle">Puntaje de Confianza</dt>
                <dd class="font-mono text-sm font-medium text-ink">{{ $analysis->confidence_score !== null ? number_format((float) $analysis->confidence_score * 100, 0) . '%' : 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-ink-subtle">Fecha y Hora</dt>
                <dd class="font-mono text-xs font-medium text-ink">{{ $analysis->created_at?->toIso8601String() }}</dd>
            </div>
            <div>
                <dt class="text-xs text-ink-subtle">Documentos de Apoyo</dt>
                <dd class="font-medium text-ink">{{ $analysis->supportingDocuments->count() }} adjuntos</dd>
            </div>
        </dl>
    </x-ui.card>

    <x-ui.card padding="md" class="flex flex-col gap-4">
        <div class="flex items-center justify-between border-b border-line pb-3">
            <h2 class="text-xl tracking-tight">Contenido Estructurado Generado (JSON)</h2>
            <x-ui.button
                size="sm"
                variant="secondary"
                onclick="navigator.clipboard.writeText(document.getElementById('analysis-json-content').innerText); alert('JSON copiado al portapapeles');"
                class="cursor-pointer"
            >
                Copiar JSON
            </x-ui.button>
        </div>
        <pre id="analysis-json-content" class="bg-canvas p-4 border border-line rounded-md text-ink text-xs font-mono overflow-x-auto max-h-96 whitespace-pre-wrap">@json($analysis->content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)</pre>
    </x-ui.card>

    @if(!empty($analysis->prompt_metadata))
        <x-ui.card padding="md" class="flex flex-col gap-4">
            <h2 class="text-xl tracking-tight border-b border-line pb-3">Metadata de Prompt y RAG</h2>
            <pre class="bg-canvas p-4 border border-line rounded-md text-ink text-xs font-mono overflow-x-auto max-h-64 whitespace-pre-wrap">@json($analysis->prompt_metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)</pre>
        </x-ui.card>
    @endif

</div>
@endsection
