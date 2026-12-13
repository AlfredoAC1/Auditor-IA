@props([
    'currentProvider' => 'groq',
    'isPro' => false,
])

<x-ui.card padding="md" class="flex flex-col gap-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-line pb-4">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h3 class="text-sm font-semibold text-ink">Proveedor de Inteligencia Artificial</h3>
                <x-ui.badge tone="neutral">Selección Activa</x-ui.badge>
            </div>
            <p class="text-xs text-ink-muted">
                Selecciona el motor de inferencia con el que se procesará tu próximo documento.
            </p>
        </div>

        <x-ui.badge tone="compliance" dot class="self-start sm:self-auto">
            Activo: {{ $currentProvider === 'nvidia_nim' ? 'NVIDIA NIM' : 'Groq Cloud' }}
        </x-ui.badge>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <form action="{{ route('dashboard.provider') }}" method="POST" class="w-full">
            @csrf
            <input type="hidden" name="provider" value="groq">
            <button type="submit" @class([
                'w-full text-left p-4 rounded-lg border transition-colors cursor-pointer flex flex-col gap-2.5',
                'bg-accent-soft/60 border-accent' => $currentProvider === 'groq',
                'bg-canvas border-line hover:bg-subtle hover:border-line-strong' => $currentProvider !== 'groq',
            ])>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-md bg-surface border border-line flex items-center justify-center text-ink font-mono font-medium text-xs">G</span>
                        <span class="text-sm font-semibold text-ink">Groq Cloud</span>
                    </div>
                    @if($currentProvider === 'groq')
                        <x-ui.badge tone="accent">Seleccionado</x-ui.badge>
                    @else
                        <span class="text-xs font-medium text-ink-muted">Activar</span>
                    @endif
                </div>

                <div class="flex items-center justify-between text-xs text-ink-muted mt-0.5">
                    <span>Modelo: <span class="font-mono text-ink">llama-3.3-70b-versatile</span></span>
                    <span class="font-medium text-ink">Ultrarrápido</span>
                </div>
            </button>
        </form>

        <form action="{{ route('dashboard.provider') }}" method="POST" class="w-full">
            @csrf
            <input type="hidden" name="provider" value="nvidia_nim">
            <button type="submit" @class([
                'w-full text-left p-4 rounded-lg border transition-colors cursor-pointer flex flex-col gap-2.5',
                'bg-accent-soft/60 border-accent' => $currentProvider === 'nvidia_nim',
                'bg-canvas border-line hover:bg-subtle hover:border-line-strong' => $currentProvider !== 'nvidia_nim',
            ])>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-md bg-surface border border-line flex items-center justify-center text-ink font-mono font-medium text-[11px]">NIM</span>
                        <span class="text-sm font-semibold text-ink">NVIDIA NIM</span>
                    </div>
                    @if($currentProvider === 'nvidia_nim')
                        <x-ui.badge tone="accent">Seleccionado</x-ui.badge>
                    @else
                        <span class="text-xs font-medium text-ink-muted">Activar</span>
                    @endif
                </div>

                <div class="flex items-center justify-between text-xs text-ink-muted mt-0.5">
                    <span>Modelo: <span class="font-mono text-ink">llama-3.3-70b-instruct</span></span>
                    <span class="font-medium text-ink">Límite: 40 RPM</span>
                </div>
            </button>
        </form>
    </div>
</x-ui.card>
