@extends('demo.layout', ['activeSection' => 'dashboard'])

@section('title', 'Dashboard Pro (Demo) - Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-7xl mx-auto w-full">

    <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-line">
        <div class="flex flex-col gap-1.5">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-3xl tracking-tight">Dashboard Pro</h1>
                <x-ui.badge tone="accent">Pro</x-ui.badge>
                <x-ui.badge tone="compliance" dot>Vista Demostrativa Estática</x-ui.badge>
            </div>
            <p class="text-sm text-ink-muted">Bienvenido, {{ $user['name'] }} · {{ $user['organization_name'] }}</p>
        </div>
        <x-ui.button onclick="document.getElementById('demo-file-input').click()" class="cursor-pointer self-start lg:self-auto shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
            </svg>
            Subir documento (Demo)
        </x-ui.button>
    </header>

    <x-ai-credits-card
        :credits-remaining="$credits['creditsRemaining']"
        :credits-quota="$credits['creditsQuota']"
        :credit-refresh-interval="$credits['creditRefreshInterval']"
        :period-expires-at="now()->addDays($credits['daysUntilRefresh'])"
        :plan-slug="$credits['planSlug']"
        :plan-name="$credits['planName']"
        :allows-model-selection="$credits['allowsModelSelection']"
    />

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <x-ui.card padding="sm" class="flex flex-col gap-1.5">
            <span class="text-xs font-medium text-ink-muted">Documentos analizados</span>
            <span class="font-serif text-4xl text-ink tracking-tight">{{ $metrics['analyzedCount'] }}</span>
            <span class="text-xs text-ink-subtle">{{ $metrics['totalDocuments'] }} de muestra precargados</span>
        </x-ui.card>
        <x-ui.card padding="sm" class="flex flex-col gap-1.5">
            <span class="text-xs font-medium text-ink-muted">Riesgos detectados</span>
            <span class="font-serif text-4xl text-ink tracking-tight">{{ $metrics['riskCount'] }}</span>
            <span class="text-xs text-ink-subtle">En documentos de demostración</span>
        </x-ui.card>
        <x-ui.card padding="sm" class="flex flex-col gap-1.5">
            <span class="text-xs font-medium text-ink-muted">Tiempo prom. análisis</span>
            <span class="font-serif text-4xl text-ink tracking-tight">{{ $metrics['avgTime'] }}s</span>
            <span class="text-xs text-ink-subtle">Referencia de procesamiento</span>
        </x-ui.card>
    </div>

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

    <x-ui.card id="ai-models-panel" padding="md" class="flex flex-col gap-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-line pb-4">
            <div class="flex flex-col gap-1">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 class="text-2xl">Ecosistema de Modelos IA</h2>
                    <x-ui.badge tone="accent">Vista Interactiva Local</x-ui.badge>
                </div>
                <p class="text-sm text-ink-muted">Haz clic en cualquier modelo para previsualizar la selección en interfaz (sin llamadas a APIs).</p>
            </div>
            <x-ui.badge tone="neutral" class="self-start sm:self-auto">Simulación UI · Cero peticiones HTTP</x-ui.badge>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($aiModels as $index => $model)
                @php $isSelected = $index === 0; @endphp
                <button
                    type="button"
                    data-demo-model-card
                    data-model-slug="{{ $model['slug'] }}"
                    data-model-name="{{ $model['display_name'] }}"
                    data-model-provider="{{ $model['provider_label'] }}"
                    @class([
                        'w-full text-left p-5 h-full rounded-lg border transition-colors cursor-pointer flex flex-col justify-between gap-4 relative',
                        'bg-accent-soft/60 border-accent' => $isSelected,
                        'bg-canvas border-line hover:border-line-strong hover:bg-subtle/60' => !$isSelected,
                    ])
                >
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-2">
                                <span data-model-dot @class([
                                    'w-2 h-2 rounded-full shrink-0',
                                    'bg-accent' => $isSelected,
                                    'bg-line-strong' => !$isSelected,
                                ])></span>
                                <span class="text-sm font-semibold text-ink">{{ $model['display_name'] }}</span>
                            </span>
                            @if(!empty($model['badge_text']))
                                <span class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-surface border border-line text-ink-muted">{{ $model['badge_text'] }}</span>
                            @endif
                        </div>
                        <span class="font-mono text-[11px] text-ink-muted">{{ $model['provider_label'] }} · {{ $model['tier_label'] }}</span>
                        <p class="text-xs text-ink-muted leading-relaxed mt-1">{{ $model['description'] }}</p>
                    </div>
                    <div class="flex items-center justify-between text-xs pt-3 border-t border-line w-full">
                        <span class="text-ink-subtle">{{ $model['footer_note'] }}</span>
                        <span data-model-status-pill @class([
                            'px-2 py-0.5 rounded text-[11px] font-medium',
                            'bg-accent text-white' => $isSelected,
                            'bg-surface border border-line text-ink-muted' => !$isSelected,
                        ])>
                            {{ $isSelected ? 'Seleccionado' : 'Activar' }}
                        </span>
                    </div>
                </button>
            @endforeach
        </div>
    </x-ui.card>

    <div id="demo-upload-zone" class="bg-surface border border-dashed border-line-strong hover:border-accent rounded-lg p-8 md:p-12 flex flex-col items-center justify-center gap-6 transition-colors">
        <input type="file" id="demo-file-input" class="hidden" accept=".pdf,.docx">

        <button type="button" onclick="document.getElementById('demo-file-input').click()" class="w-12 h-12 rounded-lg bg-subtle border border-line flex items-center justify-center text-accent hover:bg-accent-soft transition-colors cursor-pointer" aria-label="Seleccionar archivo local">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
            </svg>
        </button>

        <div class="flex flex-col items-center gap-2 text-center">
            <h2 class="text-2xl tracking-tight">Zona de Carga de Contratos (Simulación)</h2>
            <p class="text-sm text-ink-muted leading-relaxed">
                PDF o DOCX · hasta 50 MB · marco legal chileno vigente
            </p>
            <div class="inline-flex items-center gap-2 mt-1 text-xs text-ink-muted bg-subtle px-3.5 py-1.5 rounded-md border border-line">
                <span class="w-1.5 h-1.5 rounded-full bg-accent"></span>
                <span>Modelo visualizado: <strong id="demo-active-model-name" class="font-semibold text-ink">Gemma 4 31B</strong></span>
                <span class="text-ink-subtle">·</span>
                <span id="demo-active-model-provider">Cerebras AI</span>
            </div>
        </div>

        <div id="demo-upload-feedback" class="hidden w-full max-w-2xl bg-risk-soft border border-risk/25 rounded-md p-4 text-xs text-ink">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <p class="font-semibold text-risk">Subida deshabilitada en despliegue estático</p>
                    <p id="demo-upload-feedback-text" class="text-ink-muted mt-1">
                        Ningún archivo es enviado a servidores ni APIs externas en este ambiente de demostración.
                    </p>
                </div>
                @if(!empty($documents[0]))
                    <x-ui.button size="sm" variant="secondary" :href="route('demo.analysis.show', $documents[0]['slug'])" class="shrink-0">
                        Ver reporte ejemplo
                    </x-ui.button>
                @endif
            </div>
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-3">
            <x-ui.button variant="secondary" onclick="document.getElementById('demo-file-input').click()" class="cursor-pointer">
                Probar selector local
            </x-ui.button>
            @if(!empty($documents[0]))
                <x-ui.button :href="route('demo.analysis.show', $documents[0]['slug'])">
                    Abrir Auditoría de Ejemplo
                </x-ui.button>
            @endif
        </div>
    </div>

    <section id="recent-analyses-container" class="flex flex-col gap-4">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-2xl tracking-tight">Documentos de prueba pre-auditados</h2>
            <x-ui.badge tone="neutral">{{ count($documents) }} reportes disponibles</x-ui.badge>
        </div>

        <div class="overflow-x-auto bg-surface border border-line rounded-lg">
            <table class="w-full text-left border-collapse" id="documents-table">
                <thead>
                    <tr class="border-b border-line text-xs font-medium text-ink-muted bg-subtle">
                        <th class="px-6 py-3.5">Documento</th>
                        <th class="px-6 py-3.5">Motor IA</th>
                        <th class="px-6 py-3.5">Fecha</th>
                        <th class="px-6 py-3.5">Estado</th>
                        <th class="px-6 py-3.5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm text-ink">
                    @foreach($documents as $doc)
                        <tr class="hover:bg-subtle/60 transition-colors">
                            <td class="px-6 py-4 font-medium text-ink max-w-xs truncate" title="{{ $doc['original_filename'] }}">
                                {{ $doc['original_filename'] }}
                            </td>
                            <td class="px-6 py-4 font-mono text-ink-muted text-xs">
                                {{ $doc['analysis']['llm_model'] }}
                            </td>
                            <td class="px-6 py-4 text-ink-muted text-xs">
                                {{ $doc['created_at_human'] }}
                            </td>
                            <td class="px-6 py-4">
                                @include('components.document-status-badge', ['status' => $doc['status']])
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <x-ui.button size="sm" variant="secondary" :href="route('demo.analysis.show', $doc['slug'])">
                                        Ver reporte
                                    </x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" :href="route('demo.analysis.clauses', $doc['slug'])">
                                        Cláusulas
                                    </x-ui.button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modelCards = document.querySelectorAll('[data-demo-model-card]');
    const activeModelName = document.getElementById('demo-active-model-name');
    const activeModelProvider = document.getElementById('demo-active-model-provider');

    const selectedCardClasses = ['bg-accent-soft/60', 'border-accent'];
    const idleCardClasses = ['bg-canvas', 'border-line', 'hover:border-line-strong', 'hover:bg-subtle/60'];

    modelCards.forEach((card) => {
        card.addEventListener('click', () => {
            modelCards.forEach((other) => {
                other.classList.remove(...selectedCardClasses);
                other.classList.add(...idleCardClasses);
                const pill = other.querySelector('[data-model-status-pill]');
                if (pill) {
                    pill.textContent = 'Activar';
                    pill.className = 'px-2 py-0.5 rounded text-[11px] font-medium bg-surface border border-line text-ink-muted';
                }
                const dot = other.querySelector('[data-model-dot]');
                if (dot) {
                    dot.classList.remove('bg-accent');
                    dot.classList.add('bg-line-strong');
                }
            });

            card.classList.remove(...idleCardClasses);
            card.classList.add(...selectedCardClasses);

            const pill = card.querySelector('[data-model-status-pill]');
            if (pill) {
                pill.textContent = 'Seleccionado';
                pill.className = 'px-2 py-0.5 rounded text-[11px] font-medium bg-accent text-white';
            }
            const dot = card.querySelector('[data-model-dot]');
            if (dot) {
                dot.classList.remove('bg-line-strong');
                dot.classList.add('bg-accent');
            }

            if (activeModelName) {
                activeModelName.textContent = card.dataset.modelName || '';
            }
            if (activeModelProvider) {
                activeModelProvider.textContent = card.dataset.modelProvider || '';
            }
        });
    });

    const fileInput = document.getElementById('demo-file-input');
    const feedback = document.getElementById('demo-upload-feedback');
    const feedbackText = document.getElementById('demo-upload-feedback-text');

    if (fileInput && feedback && feedbackText) {
        fileInput.addEventListener('change', () => {
            const file = fileInput.files?.[0];
            if (!file) return;
            const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
            feedbackText.textContent = `Archivo seleccionado localmente: "${file.name}" (${sizeMb} MB). En el despliegue estático no se envía ni procesa mediante APIs; explora los documentos pre-auditados abajo.`;
            feedback.classList.remove('hidden');
            fileInput.value = '';
        });
    }
});
</script>
@endpush
