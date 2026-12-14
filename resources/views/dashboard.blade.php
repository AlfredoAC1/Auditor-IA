@extends('layouts.app')

@section('title', 'Dashboard - Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-6xl mx-auto w-full">

    <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-line">
        <div class="flex flex-col gap-1">
            <h1 class="text-3xl tracking-tight">Dashboard</h1>
            <p class="text-sm text-ink-muted">Bienvenido, {{ auth()->user()->name }}</p>
        </div>
        <x-ui.button onclick="document.getElementById('file-input').click()" class="cursor-pointer self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
            </svg>
            Subir documento
        </x-ui.button>
    </header>

    @if(session('success'))
        <div class="bg-compliance-soft border border-compliance/20 text-compliance rounded-md px-4 py-3 text-sm flex items-center gap-2.5">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="bg-critical-soft border border-critical/25 text-critical rounded-md px-4 py-3 text-sm flex items-center gap-2.5">
            {{ session('error') }}
        </div>
    @endif

    {{-- AI Credits card --}}
    <x-ai-credits-card
        :credits-remaining="$creditsRemaining"
        :credits-quota="$creditsQuota"
        :credit-refresh-interval="$creditRefreshInterval"
        :period-expires-at="$periodExpiresAt"
        :plan-slug="$planSlug"
        :plan-name="$planConfig['name'] ?? 'Free'"
        :allows-model-selection="$allowsModelSelection"
    />

    {{-- Quick stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <x-ui.card padding="sm" class="flex flex-col gap-1.5">
            <span class="text-xs font-medium text-ink-muted">Documentos analizados</span>
            <span class="font-serif text-4xl text-ink tracking-tight">{{ $analyzedCount }}</span>
        </x-ui.card>
        <x-ui.card padding="sm" class="flex flex-col gap-1.5">
            <span class="text-xs font-medium text-ink-muted">Cláusulas de riesgo</span>
            <span class="font-serif text-4xl text-ink tracking-tight">{{ $riskCount }}</span>
        </x-ui.card>
        <x-ui.card padding="sm" class="flex flex-col gap-1.5">
            <span class="text-xs font-medium text-ink-muted">Tiempo prom. de análisis</span>
            <span class="font-serif text-4xl text-ink tracking-tight">{{ $avgTime }}{{ $avgTime !== '--' ? ' s' : '' }}</span>
        </x-ui.card>
    </div>

    {{-- AI Engine Information Banner --}}
    <div class="bg-surface border border-line rounded-lg p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-9 h-9 rounded-md bg-subtle border border-line flex items-center justify-center text-accent shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
            <div class="flex flex-col">
                <span class="text-sm font-semibold text-ink">Motor IA: Inferencia Legal Ultrarrápida</span>
                <span class="text-xs text-ink-muted">Análisis automático con modelos optimizados para legislación chilena.</span>
            </div>
        </div>
        <a href="{{ route('landing') }}#planes" class="inline-flex items-center gap-1.5 text-xs font-medium text-accent hover:text-accent-hover hover:underline underline-offset-4 self-start sm:self-auto shrink-0">
            Desbloquear Modelos Pro &amp; Análisis Contextuales &rarr;
        </a>
    </div>

    <x-dashboard-upload-zone :is-pro="false" :selected-model="$selectedModel" :selected-model-slug="$selectedModelSlug" />

    <section id="recent-analyses-container" class="flex flex-col gap-4">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-2xl tracking-tight">Análisis recientes</h2>
            @if(count($pendingDocumentIds) > 0)
                <x-ui.badge tone="risk" dot>Procesando...</x-ui.badge>
            @endif
        </div>

        @if($documents->isEmpty())
            <div class="flex flex-col items-center justify-center p-10 bg-surface border border-dashed border-line rounded-lg text-center gap-2">
                <h3 class="text-sm font-semibold text-ink">No hay análisis disponibles</h3>
                <p class="text-xs text-ink-muted">Sube tu primer archivo PDF o DOCX para comenzar.</p>
            </div>
        @else
            <x-documents-table :documents="$documents" />
        @endif
    </section>

    <x-document-status-poller :pending-document-ids="$pendingDocumentIds" />

</div>
@endsection
