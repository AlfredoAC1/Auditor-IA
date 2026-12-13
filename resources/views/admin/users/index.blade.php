@extends('layouts.app')

@section('title', 'Gestión de Usuarios - Admin Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-7xl mx-auto w-full">

    <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-5 border-b border-line">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2 text-sm">
                <a href="{{ route('admin.dashboard') }}" class="text-ink-muted hover:text-ink transition-colors">&larr; Panel</a>
                <span class="text-ink-subtle">/</span>
                <span class="text-ink-muted">Usuarios</span>
            </div>
            <h1 class="text-3xl tracking-tight">Gestión de Usuarios</h1>
            <p class="text-sm text-ink-muted">Control de credenciales, roles administrativos y asignación de organizaciones</p>
        </div>

        <x-ui.button :href="route('admin.users.create')" class="self-start md:self-auto">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Nuevo Usuario / Admin
        </x-ui.button>
    </header>

    @if(session('success'))
        <div class="bg-compliance-soft border border-compliance/20 text-compliance rounded-md px-4 py-3 text-sm flex items-center gap-2.5">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif
    @if($errors->has('user'))
        <div class="bg-critical-soft border border-critical/25 text-critical rounded-md px-4 py-3 text-sm flex items-center gap-2.5">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            {{ $errors->first('user') }}
        </div>
    @endif

    <form method="GET" action="{{ route('admin.users.index') }}" class="bg-surface border border-line rounded-lg p-4 flex flex-col md:flex-row gap-3 items-center justify-between">
        <div class="flex flex-1 flex-col sm:flex-row gap-3 w-full">
            <div class="relative flex-1">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Buscar por nombre o correo..."
                    class="w-full h-10 bg-surface border border-line-strong rounded-md text-ink text-sm px-3.5 placeholder:text-ink-subtle focus:border-accent focus:outline-none"
                >
            </div>

            <select name="role" class="h-10 bg-surface border border-line-strong rounded-md text-ink text-sm px-3.5 focus:border-accent focus:outline-none">
                <option value="">Todos los roles</option>
                @foreach($roles as $role)
                    <option value="{{ $role->value }}" @selected($selectedRole === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>

            <select name="organization_id" class="h-10 bg-surface border border-line-strong rounded-md text-ink text-sm px-3.5 focus:border-accent focus:outline-none max-w-xs truncate">
                <option value="">Todas las organizaciones</option>
                @foreach($organizations as $org)
                    <option value="{{ $org->id }}" @selected($selectedOrg === $org->id)>{{ $org->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2 self-end md:self-auto shrink-0">
            <x-ui.button type="submit" variant="secondary" class="cursor-pointer">Filtrar</x-ui.button>
            @if($search || $selectedRole || $selectedOrg)
                <a href="{{ route('admin.users.index') }}" class="px-3 py-2 text-ink-muted hover:text-ink text-xs underline underline-offset-4">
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
                        <th class="py-3.5 px-4">Usuario</th>
                        <th class="py-3.5 px-4">Rol</th>
                        <th class="py-3.5 px-4">Organización</th>
                        <th class="py-3.5 px-4 text-center">Docs</th>
                        <th class="py-3.5 px-4 text-center">Análisis</th>
                        <th class="py-3.5 px-4 text-right">Tokens IA</th>
                        <th class="py-3.5 px-4">Registro</th>
                        <th class="py-3.5 px-4 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line text-sm">
                    @forelse($users as $user)
                        <tr class="hover:bg-subtle/60 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-subtle border border-line flex items-center justify-center text-ink text-xs font-medium shrink-0">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </div>
                                    <div class="flex flex-col truncate">
                                        <span class="font-medium text-ink truncate">{{ $user->name }}</span>
                                        <span class="text-xs text-ink-muted truncate">{{ $user->email }}</span>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-md text-xs font-medium {{ $user->role->badgeClasses() }}">
                                    {{ $user->role->label() }}
                                </span>
                            </td>

                            <td class="py-3.5 px-4 text-ink-muted">
                                {{ $user->organization?->name ?? '—' }}
                            </td>

                            <td class="py-3.5 px-4 text-center font-mono text-ink">{{ $user->documents_count }}</td>
                            <td class="py-3.5 px-4 text-center font-mono text-ink">{{ $user->analyses_count }}</td>
                            <td class="py-3.5 px-4 text-right font-mono text-ink">
                                {{ $user->total_tokens ? number_format((int) $user->total_tokens) : '0' }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-xs text-ink-muted">
                                {{ $user->created_at?->format('d/m/Y') }}
                            </td>

                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <x-ui.button size="sm" variant="secondary" :href="route('admin.users.edit', $user->id)" title="Editar usuario">
                                        Editar
                                    </x-ui.button>

                                    @if($user->id !== auth()->id())
                                        <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('¿Estás seguro de eliminar a este usuario? Esta acción es irreversible.');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" size="sm" variant="danger" class="cursor-pointer" title="Eliminar usuario">
                                                Eliminar
                                            </x-ui.button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-ink-muted text-sm">
                                No se encontraron usuarios con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="p-4 border-t border-line bg-subtle/40">
                {{ $users->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
