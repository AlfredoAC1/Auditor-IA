@extends('layouts.app')

@section('title', 'Editar Usuario - Admin Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-3xl mx-auto w-full">

    <header class="flex flex-col gap-1 pb-5 border-b border-line">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('admin.users.index') }}" class="text-ink-muted hover:text-ink transition-colors">&larr; Usuarios</a>
            <span class="text-ink-subtle">/</span>
            <span class="text-ink-muted">Editar</span>
        </div>
        <h1 class="text-3xl tracking-tight">Editar Usuario: {{ $user->name }}</h1>
        <p class="text-sm text-ink-muted">Modifica datos del perfil, permisos y reseteo de contraseñas</p>
    </header>

    <form method="POST" action="{{ route('admin.users.update', $user->id) }}" class="bg-surface border border-line rounded-lg p-6 md:p-8 flex flex-col gap-6">
        @csrf
        @method('PUT')

        <div class="flex flex-col gap-1.5">
            <label for="name" class="text-sm font-medium text-ink">
                Nombre Completo <span class="text-critical">*</span>
            </label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name', $user->name) }}"
                required
                class="w-full h-10 bg-surface border border-line-strong rounded-md focus:border-accent text-ink text-sm px-3.5 focus:outline-none"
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
                value="{{ old('email', $user->email) }}"
                required
                class="w-full h-10 bg-surface border border-line-strong rounded-md focus:border-accent text-ink text-sm px-3.5 focus:outline-none"
            >
            @error('email')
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
                            @checked(old('role', $user->role?->value) === $role->value)
                            class="mt-0.5 accent-accent"
                        >
                        <div class="flex flex-col gap-0.5">
                            <span class="font-medium text-ink text-sm">{{ $role->label() }}</span>
                            <span class="text-xs text-ink-muted">
                                {{ $role === \App\Enums\UserRole::Admin ? 'Acceso administrativo total' : 'Usuario estándar' }}
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>
            @error('role')
                <span class="text-xs text-critical">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="organization_id" class="text-sm font-medium text-ink">
                Organización Asociada
            </label>
            <select
                id="organization_id"
                name="organization_id"
                class="w-full h-10 bg-surface border border-line-strong rounded-md focus:border-accent text-ink text-sm px-3.5 focus:outline-none"
            >
                <option value="">-- Sin organización asignada --</option>
                @foreach($organizations as $org)
                    <option value="{{ $org->id }}" @selected(old('organization_id', $user->organization_id) == $org->id)>
                        {{ $org->name }} (Slug: {{ $org->slug }})
                    </option>
                @endforeach
            </select>
            @error('organization_id')
                <span class="text-xs text-critical">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex flex-col gap-1.5 pt-4 border-t border-line">
            <label for="password" class="text-sm font-medium text-ink">
                Restablecer Contraseña (Opcional)
            </label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Dejar en blanco para mantener la contraseña actual"
                class="w-full h-10 bg-surface border border-line-strong rounded-md focus:border-accent text-ink text-sm px-3.5 focus:outline-none placeholder:text-ink-subtle"
            >
            <span class="text-xs text-ink-subtle">Solo completa este campo si deseas cambiar la clave de este usuario. Mínimo 8 caracteres.</span>
            @error('password')
                <span class="text-xs text-critical">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-line">
            <x-ui.button variant="ghost" :href="route('admin.users.index')">Cancelar</x-ui.button>
            <x-ui.button type="submit" class="cursor-pointer">Guardar Cambios</x-ui.button>
        </div>

    </form>
</div>
@endsection
