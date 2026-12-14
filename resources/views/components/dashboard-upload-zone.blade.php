@props([
    'isPro' => false,
    'selectedModel' => null,
    'selectedModelSlug' => null,
    'currentProvider' => null,
])

@php
    $modelSlug = $selectedModelSlug ?? $selectedModel?->slug ?? ($isPro ? 'qwen3-max' : 'cerebras-gpt-oss-20b');
    $provider = $selectedModel?->provider ?? $currentProvider ?? ($isPro ? 'qwen_cloud' : 'cerebras');
    $maxSizeKb = (int) config('documents.upload.max_size_kb', 51200);
    $maxSizeMb = (int) max(1, round($maxSizeKb / 1024));
    $engineLabel = match ($provider) {
        'qwen_cloud' => 'Motor Pro de Alta Precisión',
        'cerebras' => 'Inferencia Acelerada',
        default => 'Motor IA Activo',
    };
@endphp

<form id="upload-zone" action="{{ route('dashboard.upload') }}" method="POST" enctype="multipart/form-data" class="bg-surface border border-dashed border-line-strong hover:border-accent rounded-lg p-8 md:p-12 flex flex-col items-center justify-center gap-6 transition-colors">
    @csrf
    <input type="hidden" name="model_slug" id="selected-model-input" value="{{ $modelSlug }}">
    <input type="hidden" name="llm_provider" value="{{ $provider }}">
    <input type="file" name="file" id="file-input" class="hidden" accept=".pdf,.docx" onchange="this.form.submit()">

    <button type="button" onclick="document.getElementById('file-input').click()" class="w-12 h-12 rounded-lg bg-subtle border border-line flex items-center justify-center text-accent hover:bg-accent-soft transition-colors cursor-pointer" aria-label="Seleccionar archivo">
        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
        </svg>
    </button>

    <div class="flex flex-col items-center gap-2 text-center">
        <h2 class="text-2xl tracking-tight">Arrastra tu documento aquí</h2>
        <p class="text-sm text-ink-muted leading-relaxed">
            PDF o DOCX · hasta {{ $maxSizeMb }} MB · marco legal chileno vigente
        </p>
        <div class="inline-flex items-center gap-2 mt-1 text-xs text-ink-muted bg-subtle px-3.5 py-1.5 rounded-md border border-line">
            <span class="w-1.5 h-1.5 rounded-full bg-accent"></span>
            <span>Modelo activo: <strong class="font-semibold text-ink">{{ $selectedModel?->display_name ?? ($isPro ? 'Qwen 3 Max' : 'GPT-OSS 20B') }}</strong></span>
            <span class="text-ink-subtle">·</span>
            <span>{{ $engineLabel }}</span>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row items-center gap-3">
        <x-ui.button variant="secondary" onclick="document.getElementById('file-input').click()" class="cursor-pointer">
            Explorar archivos
        </x-ui.button>
        <x-ui.button onclick="document.getElementById('file-input').click()" class="cursor-pointer">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
            Subir y analizar
        </x-ui.button>
    </div>
</form>
