@extends('layouts.app')

@section('title', 'Visor de Cláusulas - Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-5xl mx-auto w-full">

    @if(!$analysis)
        <div class="flex-1 flex flex-col items-center justify-center text-center gap-5 max-w-lg mx-auto w-full min-h-[75vh]">
            <div class="w-14 h-14 rounded-lg bg-surface border border-line flex items-center justify-center text-ink-muted">
                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div class="flex flex-col gap-2">
                <h1 class="text-2xl tracking-tight">Análisis no disponible</h1>
                <p class="text-sm text-ink-muted leading-relaxed">
                    No hay cláusulas disponibles para este documento. Sube un archivo en tu Dashboard para generar el reporte.
                </p>
            </div>
            <x-ui.button :href="route('dashboard')" class="mt-2">Ir al Dashboard</x-ui.button>
        </div>
    @else
        @php
            $content = $analysis->content;
            $clauses = $content['clausulas_principales'] ?? [];
        @endphp

        <header class="flex flex-col gap-3 pb-6 border-b border-line">
            <div>
                <a href="{{ route('analysis.show', $document->id) }}" class="inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Volver al Reporte
                </a>
            </div>
            <h1 class="text-3xl tracking-tight">Desglose de Cláusulas</h1>
            <p class="text-sm text-ink-muted">Analizado detalladamente con inteligencia artificial para simplificar términos legales.</p>
        </header>

        <div class="flex flex-col gap-6">
            @if(empty($clauses))
                <x-ui.card padding="lg" class="text-center text-sm text-ink-muted">
                    No se encontraron cláusulas desglosadas en el análisis.
                </x-ui.card>
            @else
                @foreach($clauses as $c)
                    <x-ui.card padding="md" class="flex flex-col gap-5 hover:border-line-strong transition-colors">
                        <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
                            <div class="flex items-baseline gap-3">
                                @if(!empty($c['numero']))
                                    <span class="font-mono text-xs text-accent font-medium bg-accent-soft px-2 py-0.5 rounded">
                                        {{ $c['numero'] }}
                                    </span>
                                @endif
                                <h2 class="text-2xl tracking-tight">{{ $c['titulo'] ?? 'Cláusula' }}</h2>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="p-5 bg-canvas border border-line rounded-md flex flex-col gap-2">
                                <h3 class="text-xs font-semibold text-ink-muted flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-ink-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Explicación Sencilla
                                </h3>
                                <p class="prose-legal text-ink leading-relaxed">
                                    {{ $c['explicacion'] ?? 'Sin explicación provista.' }}
                                </p>
                            </div>

                            <div class="p-5 bg-canvas border border-line border-l-2 border-l-accent rounded-md flex flex-col gap-2">
                                <h3 class="text-xs font-semibold text-ink-muted flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                    Implicación Legal
                                </h3>
                                <p class="prose-legal text-ink leading-relaxed">
                                    {{ $c['implicacion_legal'] ?? 'Sin implicaciones detectadas.' }}
                                </p>
                            </div>
                        </div>
                    </x-ui.card>
                @endforeach
            @endif
        </div>
    @endif

</div>
@endsection
