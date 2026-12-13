@extends('layouts.app')

@section('title', 'Crear Usuario o Administrador - Admin Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-3xl mx-auto w-full">

    <header class="flex flex-col gap-1 pb-5 border-b border-line">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('admin.users.index') }}" class="text-ink-muted hover:text-ink transition-colors">&larr; Usuarios</a>
            <span class="text-ink-subtle">/</span>
            <span class="text-ink-muted">Nuevo</span>
        </div>
        <h1 class="text-3xl tracking-tight">Crear Usuario o Administrador</h1>
        <p class="text-sm text-ink-muted">Registra una nueva cuenta con credenciales y asigna roles y organización</p>
    </header>

    <form method="POST" action="{{ route('admin.users.store') }}" class="bg-surface border border-line rounded-lg p-6 md:p-8 flex flex-col gap-6">
        @csrf

        <div class="flex flex-col gap-1.5">
            <label for="name" class="text-sm font-medium text-ink">
                Nombre Completo <span class="text-critical">*</span>
            </label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name') }}"
                required
                placeholder="Ej. Constanza Silva"
                class="w-full h-10 bg-surface border border-line-strong rounded-md focus:border-accent text-ink text-sm px-3.5 focus:outline-none placeholder:text-ink-subtle"
            >
            @error('name')
                <span class="text-xs text-critical">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="email" class="text-sm font-medium text-ink">
                Correo Electrónico <span class="text-critical">*</span>
            </label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                required
                placeholder="usuario@dominio.cl"
                class="w-full h-10 bg-surface border border-line-strong rounded-md focus:border-accent text-ink text-sm px-3.5 focus:outline-none placeholder:text-ink-subtle"
            >
            @error('email')
                <span class="text-xs text-critical">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="password" class="text-sm font-medium text-ink">
                Contraseña Inicial <span class="text-critical">*</span>
            </label>
            <input
                type="password"
                id="password"
                name="password"
                required
                placeholder="Mínimo 8 caracteres"
                class="w-full h-10 bg-surface border border-line-strong rounded-md focus:border-accent text-ink text-sm px-3.5 focus:outline-none placeholder:text-ink-subtle"
            >
            <span class="text-xs text-ink-subtle">El usuario podrá cambiar su contraseña desde su perfil una vez ingrese.</span>
            @error('password')
                <span class="text-xs text-critical">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex flex-col gap-2">
            <label class="text-sm font-medium text-ink">
                Rol del Usuario <span class="text-critical">*</span>
            </label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                @foreach($roles as $role)
                    <label class="flex items-start gap-3 p-4 bg-canvas border border-line hover:border-line-strong rounded-md cursor-pointer transition-colors">
                        <input
                            type="radio"
                            name="role"
                            value="{{ $role->value }}"
                            @checked(old('role', 'user') === $role->value)
                            class="mt-0.5 accent-accent"
                        >
                        <div class="flex flex-col gap-0.5">
                            <span class="font-medium text-ink text-sm">{{ $role->label() }}</span>
                            <span class="text-xs text-ink-muted">
                                {{ $role === \App\Enums\UserRole::Admin ? 'Acceso total a métricas, gestión y tickets' : 'Acceso estándar para analizar contratos y documentos' }}
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>
            @error('role')
                <span class="text-xs text-critical">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex flex-col gap-3 pt-4 border-t border-line">
            <label for="organization_id" class="text-sm font-medium text-ink">
                Organización (Tenant)
            </label>
            <select
                id="organization_id"
                name="organization_id"
                class="w-full h-10 bg-surface border border-line-strong rounded-md focus:border-accent text-ink text-sm px-3.5 focus:outline-none"
            >
                <option value="">-- Crear espacio u organización nueva --</option>
                @foreach($organizations as $org)
                    <option value="{{ $org->id }}" @selected(old('organization_id') == $org->id)>
                        {{ $org->name }} (ID: {{ $org->id }})
                    </option>
                @endforeach
            </select>
            <div class="flex flex-col gap-1.5 mt-1">
                <span class="text-xs text-ink-muted">O especifica el nombre de una nueva organización:</span>
                <input
                    type="text"
                    name="new_organization_name"
                    value="{{ old('new_organization_name') }}"
                    placeholder="Nombre de la nueva organización (opcional)"
                    class="w-full h-10 bg-surface border border-line-strong rounded-md focus:border-accent text-ink text-sm px-3.5 focus:outline-none placeholder:text-ink-subtle"
                >
            </div>
            @error('organization_id')
                <span class="text-xs text-critical">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-line">
            <x-ui.button variant="ghost" :href="route('admin.users.index')">Cancelar</x-ui.button>
            <x-ui.button type="submit" class="cursor-pointer">Crear Usuario</x-ui.button>
        </div>

    </form>
</div>
@endsection
