@extends('layouts.app')

@section('title', 'Dashboard Pro - Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-7xl mx-auto w-full">

    <!-- Pro Header -->
    <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-line">
        <div class="flex flex-col gap-1.5">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-3xl tracking-tight">Dashboard Pro</h1>
                <x-ui.badge tone="accent">Pro</x-ui.badge>
                <x-ui.badge tone="compliance" dot>Procesamiento integrado activo</x-ui.badge>
            </div>
            <p class="text-sm text-ink-muted">Bienvenido, {{ auth()->user()->name }} · acceso a todos los tipos de informe</p>
        </div>
        <x-ui.button onclick="document.getElementById('file-input').click()" class="cursor-pointer self-start lg:self-auto shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
            </svg>
            Subir documento
        </x-ui.button>
    </header>

    @if(session('success'))
        <div class="bg-compliance-soft border border-compliance/20 text-compliance rounded-md px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-critical-soft border border-critical/25 text-critical rounded-md px-4 py-3 text-sm">{{ session('error') }}</div>
    @endif

    {{-- AI Credits card --}}
    <x-ai-credits-card
        :credits-remaining="$creditsRemaining"
        :credits-quota="$creditsQuota"
        :credit-refresh-interval="$creditRefreshInterval"
        :period-expires-at="$periodExpiresAt"
        :plan-slug="$planSlug"
        :plan-name="$planConfig['name'] ?? 'Pro'"
        :allows-model-selection="$allowsModelSelection"
    />

    <!-- Pro metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <x-ui.card padding="sm" class="flex flex-col gap-1.5">
            <span class="text-xs font-medium text-ink-muted">Documentos analizados</span>
            <span class="font-serif text-4xl text-ink tracking-tight">{{ $analyzedCount }}</span>
            <span class="text-xs text-ink-subtle">{{ $documents->count() }} subidos en total</span>
        </x-ui.card>
        <x-ui.card padding="sm" class="flex flex-col gap-1.5">
            <span class="text-xs font-medium text-ink-muted">Riesgos detectados</span>
            <span class="font-serif text-4xl text-ink tracking-tight">{{ $riskCount }}</span>
            <span class="text-xs text-ink-subtle">En todos tus documentos</span>
        </x-ui.card>
        <x-ui.card padding="sm" class="flex flex-col gap-1.5">
            <span class="text-xs font-medium text-ink-muted">Tiempo prom. análisis</span>
            <span class="font-serif text-4xl text-ink tracking-tight">{{ $avgTime }}{{ $avgTime !== '--' ? 's' : '' }}</span>
            <span class="text-xs text-ink-subtle">Procesamiento prioritario</span>
        </x-ui.card>
    </div>

    <!-- Analysis types panel (Pro exclusive) -->
    <x-ui.card id="analysis-types-panel" padding="md" class="flex flex-col gap-5">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl">Tipos de análisis disponibles</h2>
            <p class="text-sm text-ink-muted">Como usuario Pro tienes acceso a todos los informes especializados.</p>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            @foreach(\App\Enums\AnalysisType::cases() as $type)
                <div class="flex items-start gap-3 p-4 bg-canvas border border-line rounded-md">
                    <div class="w-8 h-8 rounded-md bg-surface border border-line flex items-center justify-center shrink-0 text-accent">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div class="flex flex-col gap-1 min-w-0">
                        <span class="text-sm font-semibold text-ink">{{ $type->label() }}</span>
                        <span class="text-xs text-ink-muted leading-relaxed">{{ $type->description() }}</span>
                        <span class="font-mono text-[11px] text-accent font-medium mt-1">{{ $analysisTypeCounts[$type->value] ?? 0 }} este mes</span>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    <!-- Pro AI Model Ecosystem Showcase -->
    <x-ui.card id="ai-models-panel" padding="md" class="flex flex-col gap-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-line pb-4">
            <div class="flex flex-col gap-1">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 class="text-2xl">Ecosistema de Modelos IA</h2>
                    <x-ui.badge tone="accent">Motor Pro Activo</x-ui.badge>
                </div>
                <p class="text-sm text-ink-muted">Haz clic en cualquier modelo para seleccionarlo como motor activo de tus análisis.</p>
            </div>
            <x-ui.badge tone="neutral" class="self-start sm:self-auto">Selección por análisis disponible</x-ui.badge>
        </div>

        @php
            $activeSlug = $selectedModelSlug ?? 'qwen3-max';
            $proModels = ($availableModels ?? collect())->where('provider', 'qwen_cloud')->values();

            $modelCards = $proModels->isNotEmpty()
                ? $proModels->map(function (\App\Models\AiModel $model): array {
                    $multiplier = rtrim(rtrim(number_format((float) $model->credit_multiplier, 1, '.', ''), '0'), '.');

                    return [
                        'slug' => $model->slug,
                        'name' => $model->display_name,
                        'meta' => "{$model->tier->label()} ({$multiplier}x)",
                        'desc' => $model->tier->description(),
                        'foot' => number_format((int) $model->max_tokens, 0, ',', '.') . ' tokens máx.',
                        'tag' => $model->slug === 'qwen3-max' ? 'Recomendado' : null,
                    ];
                })->all()
                : [
                    [
                        'slug' => 'qwen3-14b',
                        'name' => 'Qwen 3.5 Flash',
                        'meta' => 'Ligero (1x)',
                        'desc' => 'Modelos rápidos y eficientes para análisis básicos.',
                        'foot' => '4.096 tokens máx.',
                        'tag' => null,
                    ],
                    [
                        'slug' => 'qwen3-max',
                        'name' => 'Qwen 3.8 Flash',
                        'meta' => 'Estándar (2x)',
                        'desc' => 'Modelos balanceados para análisis generales.',
                        'foot' => '8.192 tokens máx.',
                        'tag' => 'Recomendado',
                    ],
                    [
                        'slug' => 'qwen3-5-flash',
                        'name' => 'Qwen Flash',
                        'meta' => 'Avanzado (3x)',
                        'desc' => 'Modelos potentes para análisis complejos.',
                        'foot' => '16.384 tokens máx.',
                        'tag' => null,
                    ],
                    [
                        'slug' => 'qwen-3-7-flash',
                        'name' => 'Qwen 3.8 Flash (Profundo)',
                        'meta' => 'Premium (4x)',
                        'desc' => 'Modelos de última generación para máxima precisión.',
                        'foot' => '32.768 tokens máx.',
                        'tag' => null,
                    ],
                ];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ($modelCards as $card)
                @php $isSelected = $activeSlug === $card['slug']; @endphp
                <form action="{{ route('dashboard.model') }}" method="POST" class="h-full">
                    @csrf
                    <input type="hidden" name="model_slug" value="{{ $card['slug'] }}">
                    <button type="submit" @class([
                        'w-full text-left p-5 h-full rounded-lg border transition-colors cursor-pointer flex flex-col justify-between gap-4 relative',
                        'bg-accent-soft/60 border-accent' => $isSelected,
                        'bg-canvas border-line hover:border-line-strong hover:bg-subtle/60' => !$isSelected,
                    ])>
                        <div class="flex flex-col gap-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-2">
                                    <span @class([
                                        'w-2 h-2 rounded-full shrink-0',
                                        'bg-accent' => $isSelected,
                                        'bg-line-strong' => !$isSelected,
                                    ])></span>
                                    <span class="text-sm font-semibold text-ink">{{ $card['name'] }}</span>
                                </span>
                                @if ($card['tag'])
                                    <span class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-surface border border-line text-ink-muted">{{ $card['tag'] }}</span>
                                @endif
                            </div>
                            <span class="font-mono text-[11px] text-ink-muted">{{ $card['meta'] }}</span>
                            <p class="text-xs text-ink-muted leading-relaxed mt-1">{{ $card['desc'] }}</p>
                        </div>
                        <div class="flex items-center justify-between text-xs pt-3 border-t border-line w-full">
                            <span class="text-ink-subtle">{{ $card['foot'] }}</span>
                            <span @class([
                                'px-2 py-0.5 rounded text-[11px] font-medium',
                                'bg-accent text-white' => $isSelected,
                                'bg-surface border border-line text-ink-muted' => !$isSelected,
                            ])>
                                {{ $isSelected ? 'Seleccionado' : 'Activar' }}
                            </span>
                        </div>
                    </button>
                </form>
            @endforeach
        </div>
    </x-ui.card>

    <x-dashboard-upload-zone :is-pro="true" :selected-model="$selectedModel" :selected-model-slug="$selectedModelSlug" />

    <!-- Documents table -->
    <section id="recent-analyses-container" class="flex flex-col gap-4">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-2xl tracking-tight">Análisis recientes</h2>
            @if(count($pendingDocumentIds) > 0)
                <x-ui.badge tone="risk" dot>{{ count($pendingDocumentIds) }} en procesamiento...</x-ui.badge>
            @endif
        </div>

        @if($documents->isEmpty())
            <div class="flex flex-col items-center justify-center p-10 bg-surface border border-dashed border-line rounded-lg text-center gap-2">
                <h3 class="text-sm font-semibold text-ink">No hay análisis disponibles</h3>
                <p class="text-xs text-ink-muted">Sube tu primer contrato para comenzar.</p>
            </div>
        @else
            <x-documents-table :documents="$documents" />
        @endif
    </section>

    <x-document-status-poller :pending-document-ids="$pendingDocumentIds" />

</div>
@endsection
