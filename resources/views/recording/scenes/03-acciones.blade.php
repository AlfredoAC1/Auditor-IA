@extends('recording.layout', ['activeNav' => 'audit'])

@section('scene')
<div
    x-data="{
        activeAction: '{{ $contract['actions'][0]['index'] }}',
        accepted: [],
        toggleAccept(idx) {
            if (this.accepted.includes(idx)) {
                this.accepted = this.accepted.filter(i => i !== idx);
            } else {
                this.accepted.push(idx);
            }
        }
    }"
    class="p-8 max-w-6xl mx-auto w-full h-full flex flex-col gap-6"
>
    <header class="flex items-center justify-between border-b border-line pb-4 shrink-0">
        <div>
            <p class="text-xs text-ink-muted mb-1">{{ $contract['filename'] }}</p>
            <h1 class="text-3xl tracking-tight">Acciones sugeridas para negociación</h1>
        </div>
        <x-ui.badge tone="accent">{{ count($contract['actions']) }} recomendaciones priorizadas</x-ui.badge>
    </header>

    <div class="grid grid-cols-[1fr_1fr] gap-6 flex-1 min-h-0">
        {{-- Numbered prioritized list --}}
        <ol class="flex flex-col gap-3.5">
            @foreach ($contract['actions'] as $action)
                <li
                    data-scene-action="{{ $action['index'] }}"
                    @click="activeAction = '{{ $action['index'] }}'"
                    :class="activeAction === '{{ $action['index'] }}'
                        ? 'bg-surface border-accent border-l-2'
                        : 'bg-surface border-line hover:bg-subtle/60'"
                    class="p-5 rounded-lg border transition-colors cursor-pointer flex flex-col gap-2.5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-baseline gap-2.5">
                            <span class="font-mono text-xs text-accent font-medium">{{ $action['index'] }}</span>
                            <h2 class="font-sans text-base font-semibold text-ink">{{ $action['title'] }}</h2>
                        </div>
                        <x-ui.badge :tone="$action['priority'] === 'alta' ? 'critical' : 'risk'" class="shrink-0 capitalize">
                            {{ $action['priority'] }}
                        </x-ui.badge>
                    </div>

                    <p class="text-sm text-ink-muted leading-relaxed pl-6">{{ $action['rationale'] }}</p>

                    <div class="flex items-center justify-between pl-6 pt-1">
                        <span class="font-mono text-[11px] text-ink-subtle">{{ $action['clause'] }} · {{ $action['citation'] }}</span>
                        <span
                            x-show="accepted.includes('{{ $action['index'] }}')"
                            x-cloak
                            class="text-xs font-medium text-compliance"
                        >Incorporada al pliego</span>
                    </div>
                </li>
            @endforeach
        </ol>

        {{-- Action detail & negotiation note --}}
        <div class="bg-surface border border-line rounded-lg p-7 flex flex-col justify-between gap-6">
            @foreach ($contract['actions'] as $action)
                <div x-show="activeAction === '{{ $action['index'] }}'" @if ($loop->index !== 0) x-cloak @endif class="flex flex-col gap-5">
                    <div class="flex items-center justify-between border-b border-line pb-4">
                        <span class="font-mono text-xs text-ink-muted">Recomendación {{ $action['index'] }} · {{ $action['clause'] }}</span>
                        <span class="font-mono text-xs text-accent">{{ $action['citation'] }}</span>
                    </div>

                    <h3 class="font-serif text-2xl leading-snug text-ink">{{ $action['title'] }}</h3>

                    <div class="p-5 rounded-md bg-canvas border border-line border-l-2 border-l-accent flex flex-col gap-2">
                        <span class="text-xs font-medium text-ink-muted">Criterio propuesto para contraoferta</span>
                        <p class="prose-legal text-sm text-ink leading-relaxed">{{ $action['proposal'] }}</p>
                    </div>

                    <div class="p-4 rounded-md bg-subtle border border-line text-xs text-ink-muted leading-relaxed">
                        <strong class="font-semibold text-ink">Fundamento jurídico:</strong> {{ $action['rationale'] }}
                    </div>

                    <div class="pt-2">
                        <button
                            type="button"
                            data-scene-accept="{{ $action['index'] }}"
                            @click="toggleAccept('{{ $action['index'] }}')"
                            :class="accepted.includes('{{ $action['index'] }}')
                                ? 'bg-compliance-soft border-compliance/30 text-compliance'
                                : 'bg-accent border-accent text-white hover:bg-accent-hover'"
                            class="h-10 px-5 rounded-md border text-sm font-medium transition-colors"
                            x-text="accepted.includes('{{ $action['index'] }}') ? 'Marcada para revisión legal' : 'Marcar para revisión con contraparte'"
                        ></button>
                    </div>
                </div>
            @endforeach

            <p class="text-xs text-ink-subtle border-t border-line pt-4">
                Las recomendaciones deben ser validadas por un abogado habilitado antes de enviar la versión final.
            </p>
        </div>
    </div>
</div>
@endsection
