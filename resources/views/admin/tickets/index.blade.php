@extends('layouts.app')

@section('title', 'Tickets de Soporte y Errores - Admin Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-7xl mx-auto w-full">

    <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-5 border-b border-line">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2 text-sm">
                <a href="{{ route('admin.dashboard') }}" class="text-ink-muted hover:text-ink transition-colors">&larr; Panel</a>
                <span class="text-ink-subtle">/</span>
                <span class="text-ink-muted">Tickets</span>
            </div>
            <h1 class="text-3xl tracking-tight">Tickets de Reporte de Errores</h1>
            <p class="text-sm text-ink-muted">Revisión, gestión y resolución de fallos reportados por los usuarios</p>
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

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-line pb-2">
        <div class="flex gap-1">
            <a href="{{ route('admin.tickets.index', ['status' => 'new', 'search' => $search]) }}"
               @class([
                   'px-4 py-2 text-sm font-medium border-b-2 -mb-2.5 transition-colors',
                   'border-accent text-accent' => $currentStatus === 'new',
                   'border-transparent text-ink-muted hover:text-ink' => $currentStatus !== 'new',
               ])>
                Nuevos ({{ $newCount }})
            </a>
            <a href="{{ route('admin.tickets.index', ['status' => 'resolved', 'search' => $search]) }}"
               @class([
                   'px-4 py-2 text-sm font-medium border-b-2 -mb-2.5 transition-colors',
                   'border-accent text-accent' => $currentStatus === 'resolved',
                   'border-transparent text-ink-muted hover:text-ink' => $currentStatus !== 'resolved',
               ])>
                Resueltos ({{ $resolvedCount }})
            </a>
            <a href="{{ route('admin.tickets.index', ['status' => 'all', 'search' => $search]) }}"
               @class([
                   'px-4 py-2 text-sm font-medium border-b-2 -mb-2.5 transition-colors',
                   'border-accent text-accent' => $currentStatus === 'all',
                   'border-transparent text-ink-muted hover:text-ink' => $currentStatus !== 'all',
               ])>
                Todos ({{ $newCount + $resolvedCount }})
            </a>
        </div>

        <form method="GET" action="{{ route('admin.tickets.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $currentStatus }}">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Buscar ticket..."
                class="h-9 bg-surface border border-line-strong rounded-md text-ink text-sm px-3 placeholder:text-ink-subtle focus:border-accent focus:outline-none"
            >
            <x-ui.button type="submit" size="sm" variant="secondary" class="cursor-pointer">Buscar</x-ui.button>
        </form>
    </div>

    <div class="flex flex-col gap-4">
        @forelse($tickets as $ticket)
            <x-ui.card padding="md" class="flex flex-col gap-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-line pb-3">
                    <div class="flex items-center gap-3 flex-wrap">
                        <span class="font-mono text-xs text-ink-subtle">#{{ $ticket->id }}</span>
                        <h2 class="text-xl tracking-tight">{{ $ticket->title }}</h2>
                        <span class="px-2 py-0.5 rounded-md text-xs font-medium {{ $ticket->status->badgeClasses() }}">
                            {{ $ticket->status->label() }}
                        </span>
                    </div>
                    <span class="font-mono text-xs text-ink-muted">
                        Reportado: {{ $ticket->created_at?->format('d/m/Y H:i') }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-5 text-sm">
                    <div class="md:col-span-1 flex flex-col gap-1 border-r-0 md:border-r border-line pr-0 md:pr-4">
                        <span class="text-xs text-ink-subtle">Usuario</span>
                        <span class="font-medium text-ink truncate">{{ $ticket->user?->name ?? 'Usuario eliminado' }}</span>
                        <span class="text-xs text-ink-muted truncate">{{ $ticket->user?->email }}</span>
                        <span class="text-xs text-ink-subtle mt-2">Organización</span>
                        <span class="text-xs font-medium text-ink truncate">{{ $ticket->organization?->name ?? '—' }}</span>
                    </div>

                    <div class="md:col-span-3 flex flex-col justify-between gap-4">
                        <div class="bg-canvas p-4 border border-line rounded-md text-ink text-sm whitespace-pre-wrap leading-relaxed">
                            {{ $ticket->description }}
                        </div>

                        <div class="flex items-center justify-between gap-4">
                            @if($ticket->isResolved())
                                <div class="text-xs text-compliance flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Resuelto por {{ $ticket->resolver?->name ?? 'Admin' }} el {{ $ticket->resolved_at?->format('d/m/Y H:i') }}
                                </div>
                            @else
                                <div></div>
                                <form action="{{ route('admin.tickets.resolve', $ticket->id) }}" method="POST">
                                    @csrf
                                    <x-ui.button type="submit" size="sm" variant="secondary" class="cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-compliance" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Marcar como Resuelto (Descartar)
                                    </x-ui.button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.card padding="lg" class="text-center text-ink-muted text-sm">
                No hay tickets en esta sección.
            </x-ui.card>
        @endforelse

        @if($tickets->hasPages())
            <div class="mt-2">
                {{ $tickets->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
