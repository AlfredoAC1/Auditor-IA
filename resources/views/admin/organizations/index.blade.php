@extends('layouts.app')

@section('title', 'Gestión de Organizaciones - Admin Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-7xl mx-auto w-full">

    <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-5 border-b border-line">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2 text-sm">
                <a href="{{ route('admin.dashboard') }}" class="text-ink-muted hover:text-ink transition-colors">&larr; Panel</a>
                <span class="text-ink-subtle">/</span>
                <span class="text-ink-muted">Organizaciones</span>
            </div>
            <h1 class="text-3xl tracking-tight">Gestión de Organizaciones</h1>
            <p class="text-sm text-ink-muted">Supervisión de tenants, estado de suscripciones y cuotas de créditos IA</p>
        </div>
    </header>

    @if(session('success'))
        <div class="bg-compliance-soft border border-compliance/20 text-compliance rounded-md px-4 py-3 text-sm flex items-center gap-2.5">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    <form method="GET" action="{{ route('admin.organizations.index') }}" class="bg-surface border border-line rounded-lg p-4 flex flex-col sm:flex-row gap-3 items-center justify-between">
        <div class="relative flex-1 w-full">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Buscar por nombre, slug o RUT..."
                class="w-full h-10 bg-surface border border-line-strong rounded-md text-ink text-sm px-3.5 placeholder:text-ink-subtle focus:border-accent focus:outline-none"
            >
        </div>
        <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
            <x-ui.button type="submit" variant="secondary" class="cursor-pointer">Buscar</x-ui.button>
            @if($search)
                <a href="{{ route('admin.organizations.index') }}" class="px-3 py-2 text-ink-muted hover:text-ink text-xs underline underline-offset-4">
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
                        <th class="py-3.5 px-4">Organización</th>
                        <th class="py-3.5 px-4">Estado</th>
                        <th class="py-3.5 px-4">Plan Activo</th>
                        <th class="py-3.5 px-4 text-center">Miembros</th>
                        <th class="py-3.5 px-4 text-center">Documentos</th>
                        <th class="py-3.5 px-4 text-center">Análisis</th>
                        <th class="py-3.5 px-4">Créditos IA</th>
                        <th class="py-3.5 px-4 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm">
                    @forelse($organizations as $org)
                        <tr class="hover:bg-subtle/60 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex flex-col">
                                    <span class="font-medium text-ink">{{ $org->name }}</span>
                                    <span class="font-mono text-[11px] text-ink-subtle">{{ $org->slug }} · UUID: {{ substr($org->uuid, 0, 8) }}...</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($org->is_active)
                                    <x-ui.badge tone="compliance">Activa</x-ui.badge>
                                @else
                                    <x-ui.badge tone="critical">Inactiva</x-ui.badge>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @php $plan = $org->activePlan() ?? $org->currentPlan(); @endphp
                                <span class="text-xs font-medium text-ink">{{ $plan?->name ?? 'Free' }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono text-ink">{{ $org->users_count }}</td>
                            <td class="py-3.5 px-4 text-center font-mono text-ink">{{ $org->documents_count }}</td>
                            <td class="py-3.5 px-4 text-center font-mono text-ink">{{ $org->analyses_count }}</td>
                            <td class="py-3.5 px-4 font-mono text-xs text-ink-muted">
                                @if($org->creditLedger)
                                    {{ number_format($org->creditLedger->credits_remaining) }} / {{ number_format($org->creditLedger->credits_quota) }}
                                @else
                                    <span class="text-ink-subtle">—</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <form action="{{ route('admin.organizations.toggle', $org->id) }}" method="POST" class="inline">
                                    @csrf
                                    <x-ui.button
                                        type="submit"
                                        size="sm"
                                        :variant="$org->is_active ? 'danger' : 'secondary'"
                                        class="cursor-pointer"
                                        onclick="return confirm('¿Confirmas cambiar el estado de esta organización?');"
                                    >
                                        {{ $org->is_active ? 'Desactivar' : 'Activar' }}
                                    </x-ui.button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-ink-muted text-sm">
                                No se encontraron organizaciones.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($organizations->hasPages())
            <div class="p-4 border-t border-line bg-subtle/40">
                {{ $organizations->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
