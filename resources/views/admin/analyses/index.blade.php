@extends('layouts.app')

@section('title', 'Auditoría de Análisis - Admin Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-7xl mx-auto w-full">

    <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-5 border-b border-line">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2 text-sm">
                <a href="{{ route('admin.dashboard') }}" class="text-ink-muted hover:text-ink transition-colors">&larr; Panel</a>
                <span class="text-ink-subtle">/</span>
                <span class="text-ink-muted">Auditoría</span>
            </div>
            <h1 class="text-3xl tracking-tight">Auditoría de Análisis</h1>
            <p class="text-sm text-ink-muted">Registro y trazabilidad técnica de todas las ejecuciones IA del sistema</p>
        </div>
    </header>

    <form method="GET" action="{{ route('admin.analyses.index') }}" class="bg-surface border border-line rounded-lg p-4 flex flex-col md:flex-row gap-3 items-center justify-between">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 w-full flex-1">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Buscar por documento o usuario..."
                class="h-10 bg-surface border border-line-strong rounded-md text-ink text-sm px-3 placeholder:text-ink-subtle focus:border-accent focus:outline-none"
            >

            <select name="type" class="h-10 bg-surface border border-line-strong rounded-md text-ink text-sm px-3 focus:border-accent focus:outline-none">
                <option value="">Todos los tipos</option>
                @foreach($types as $t)
                    <option value="{{ $t->value }}" @selected($selectedType === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>

            <select name="status" class="h-10 bg-surface border border-line-strong rounded-md text-ink text-sm px-3 focus:border-accent focus:outline-none">
                <option value="">Todos los estados</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected($selectedStatus === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>

            <select name="organization_id" class="h-10 bg-surface border border-line-strong rounded-md text-ink text-sm px-3 focus:border-accent focus:outline-none truncate">
                <option value="">Todas las orgs</option>
                @foreach($organizations as $org)
                    <option value="{{ $org->id }}" @selected($selectedOrg === $org->id)>{{ $org->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2 self-end md:self-auto shrink-0">
            <x-ui.button type="submit" variant="secondary" class="cursor-pointer">Filtrar</x-ui.button>
            @if($search || $selectedType || $selectedStatus || $selectedOrg)
                <a href="{{ route('admin.analyses.index') }}" class="px-2.5 py-2 text-ink-muted hover:text-ink text-xs underline underline-offset-4">
                    Limpiar
                </a>
            @endif
        </div>
    </form>

    <div class="bg-surface border border-line rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-line bg-subtle text-xs font-medium text-ink-muted">
                        <th class="py-3.5 px-4">Documento</th>
                        <th class="py-3.5 px-4">Tipo</th>
                        <th class="py-3.5 px-4">Organización / Usuario</th>
                        <th class="py-3.5 px-4">Modelo LLM</th>
                        <th class="py-3.5 px-4 text-right">Tokens In / Out</th>
                        <th class="py-3.5 px-4 text-center">Latencia</th>
                        <th class="py-3.5 px-4 text-center">Estado</th>
                        <th class="py-3.5 px-4 text-right">Detalle</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm">
                    @forelse($analyses as $analysis)
                        <tr class="hover:bg-subtle/60 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex flex-col">
                                    <span class="font-medium text-ink truncate max-w-xs" title="{{ $analysis->document?->original_filename }}">
                                        {{ $analysis->document?->original_filename ?? '—' }}
                                    </span>
                                    <span class="font-mono text-[11px] text-ink-subtle">{{ $analysis->created_at?->format('d/m/Y H:i') }}</span>
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <x-ui.badge tone="neutral">{{ $analysis->analysis_type->label() }}</x-ui.badge>
                            </td>

                            <td class="py-3.5 px-4 text-ink-muted">
                                <div class="flex flex-col text-xs">
                                    <span class="font-medium text-ink truncate max-w-40">{{ $analysis->organization?->name ?? '—' }}</span>
                                    <span class="text-ink-subtle truncate max-w-40">{{ $analysis->requester?->email ?? '—' }}</span>
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="flex flex-col text-xs">
                                    <span class="font-mono text-ink font-medium truncate max-w-32">{{ $analysis->llm_model }}</span>
                                    <span class="text-ink-subtle text-[11px]">{{ $analysis->llm_provider }}</span>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 text-right">
                                <div class="flex flex-col font-mono text-xs">
                                    <span class="text-ink font-medium">{{ number_format($analysis->totalTokens()) }}</span>
                                    <span class="text-ink-subtle text-[11px]">
                                        {{ number_format($analysis->input_tokens) }} / {{ number_format($analysis->output_tokens) }}
                                    </span>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 text-center font-mono text-xs text-ink-muted">
                                {{ $analysis->processing_time_ms ? number_format($analysis->processing_time_ms / 1000, 1) . 's' : '—' }}
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                <x-document-status-badge :status="$analysis->status" />
                            </td>

                            <td class="py-3.5 px-4 text-right">
                                <x-ui.button size="sm" variant="secondary" :href="route('admin.analyses.show', $analysis->id)" title="Ver auditoría detallada">
                                    Inspeccionar
                                </x-ui.button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-ink-muted text-sm">
                                No se encontraron registros de análisis con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($analyses->hasPages())
            <div class="p-4 border-t border-line bg-subtle/40">
                {{ $analyses->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
