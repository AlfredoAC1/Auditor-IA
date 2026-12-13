@extends('recording.layout', ['activeNav' => 'dashboard'])

@section('scene')
<div
    x-data="{
        stage: 'idle',
        progress: 0,
        startUpload() {
            if (this.stage !== 'idle') return;
            this.stage = 'extracting';
            this.progress = 28;
            setTimeout(() => {
                this.stage = 'analyzing';
                this.progress = 72;
            }, 1700);
            setTimeout(() => {
                this.stage = 'processed';
                this.progress = 100;
            }, 3900);
        }
    }"
    class="p-10 max-w-5xl mx-auto w-full flex flex-col gap-7"
>
    <header class="flex items-center justify-between border-b border-line pb-5">
        <div>
            <p class="text-xs text-ink-muted mb-1">Estudio Jurídico Silva &amp; Asociados</p>
            <h1 class="text-3xl tracking-tight">Carga y auditoría de contratos</h1>
        </div>
        <x-ui.badge tone="accent">{{ $contract['model'] }}</x-ui.badge>
    </header>

    {{-- Upload Zone --}}
    <div class="bg-surface border border-dashed border-line-strong rounded-lg p-10 flex flex-col items-center text-center gap-5">
        <div class="w-12 h-12 rounded-lg bg-subtle border border-line flex items-center justify-center text-accent">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
            </svg>
        </div>

        <div class="flex flex-col gap-1.5">
            <h2 class="text-2xl tracking-tight">Suba un contrato PDF o DOCX</h2>
            <p class="text-sm text-ink-muted">Almacenamiento privado por organización · extracción y análisis asíncrono</p>
        </div>

        <div class="flex items-center gap-3">
            <button
                type="button"
                data-scene-trigger="upload"
                @click="startUpload()"
                class="inline-flex items-center gap-2 h-11 px-6 rounded-md bg-accent hover:bg-accent-hover text-white text-sm font-medium transition-colors"
            >
                Seleccionar {{ $contract['filename'] }}
            </button>
        </div>
    </div>

    {{-- Live Queue Status Table --}}
    <div class="bg-surface border border-line rounded-lg overflow-hidden">
        <div class="px-6 py-3.5 border-b border-line bg-subtle flex items-center justify-between">
            <span class="text-xs font-medium text-ink-muted">Cola de procesamiento documental</span>
            <span class="font-mono text-xs text-ink-subtle" x-text="stage === 'idle' ? 'En espera' : `${progress}%`"></span>
        </div>

        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-line text-xs font-medium text-ink-muted">
                    <th class="px-6 py-3">Documento</th>
                    <th class="px-6 py-3">Tamaño</th>
                    <th class="px-6 py-3">Etapa</th>
                    <th class="px-6 py-3 text-right">Resultado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line text-sm">
                <tr x-show="stage !== 'idle'" x-cloak class="bg-canvas/70">
                    <td class="px-6 py-4 font-medium text-ink">{{ $contract['filename'] }}</td>
                    <td class="px-6 py-4 font-mono text-xs text-ink-muted">{{ $contract['file_size'] }}</td>
                    <td class="px-6 py-4">
                        <template x-if="stage === 'extracting'">
                            <x-ui.badge tone="risk" dot>Extrayendo texto...</x-ui.badge>
                        </template>
                        <template x-if="stage === 'analyzing'">
                            <x-ui.badge tone="accent" dot>Analizando cláusulas...</x-ui.badge>
                        </template>
                        <template x-if="stage === 'processed'">
                            <x-ui.badge tone="compliance" dot>Auditado · 4 riesgos</x-ui.badge>
                        </template>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <span x-show="stage !== 'processed'" class="font-mono text-xs text-ink-subtle" x-text="`${progress}%`"></span>
                        <span x-show="stage === 'processed'" class="inline-flex items-center px-3 py-1 rounded-md border border-line-strong bg-surface text-xs font-medium text-ink">
                            Ver dictamen
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="px-6 py-4 font-medium text-ink">NDA_Confidencialidad_Software_Chile.docx</td>
                    <td class="px-6 py-4 font-mono text-xs text-ink-muted">0,48 MB</td>
                    <td class="px-6 py-4"><x-ui.badge tone="compliance" dot>Listo</x-ui.badge></td>
                    <td class="px-6 py-4 text-right text-xs text-ink-muted">Ver dictamen</td>
                </tr>
                <tr>
                    <td class="px-6 py-4 font-medium text-ink">Contrato_Arriendo_Comercial_Providencia_2026.pdf</td>
                    <td class="px-6 py-4 font-mono text-xs text-ink-muted">1,49 MB</td>
                    <td class="px-6 py-4"><x-ui.badge tone="compliance" dot>Listo</x-ui.badge></td>
                    <td class="px-6 py-4 text-right text-xs text-ink-muted">Ver dictamen</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
