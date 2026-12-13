@extends('layouts.app')

@section('title', 'Configuración - Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-4xl mx-auto w-full">

    {{-- Header --}}
    <header class="flex flex-col gap-1 pb-5 border-b border-line">
        <h1 class="text-3xl tracking-tight">Configuración</h1>
        <p class="text-sm text-ink-muted">Administra tu cuenta, seguridad y preferencias</p>
    </header>

    {{-- Flash messages --}}
    @if(session('success'))
        <div id="flash-success" class="bg-compliance-soft border border-compliance/20 text-compliance rounded-md px-4 py-3 text-sm flex items-center gap-2.5">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div id="flash-error" class="bg-critical-soft border border-critical/25 text-critical rounded-md px-4 py-3 text-sm flex items-center gap-2.5">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            {{ session('error') }}
        </div>
    @endif

    {{-- Tabs --}}
    <div id="settings-tabs" class="flex flex-wrap gap-1 border-b border-line">
        @foreach([
            ['profile',    'Perfil',      'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
            ['security',   'Seguridad',   'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
            ['appearance', 'Apariencia',  'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01'],
            ['account',    'Cuenta',      'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16'],
        ] as [$key, $label, $icon])
            <button
                id="tab-btn-{{ $key }}"
                onclick="switchTab('{{ $key }}')"
                class="settings-tab-btn flex items-center gap-2 px-4 py-2.5 text-sm font-medium transition-colors border-b-2 -mb-px cursor-pointer"
                data-tab="{{ $key }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
                </svg>
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- TAB: PERFIL --}}
    <div id="tab-profile" class="settings-tab flex flex-col gap-6">

        <x-ui.card padding="md" class="flex flex-col gap-5">
            <div class="flex flex-col gap-1">
                <h2 class="text-2xl tracking-tight">Foto de perfil</h2>
                <p class="text-sm text-ink-muted">Formatos permitidos: JPG, PNG, WebP · Máximo 2 MB</p>
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6">
                <div class="relative group shrink-0">
                    @if($user->avatarUrl())
                        <img
                            id="avatar-preview"
                            src="{{ $user->avatarUrl() }}"
                            alt="Avatar de {{ $user->name }}"
                            class="w-24 h-24 rounded-full object-cover border border-line"
                        >
                    @else
                        <div id="avatar-preview-initials" class="w-24 h-24 rounded-full bg-subtle border border-line flex items-center justify-center">
                            <span class="font-serif text-3xl text-ink">{{ $user->initials() }}</span>
                        </div>
                    @endif
                    <div class="absolute inset-0 rounded-full bg-ink/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center cursor-pointer"
                         onclick="document.getElementById('avatar-file').click()">
                        <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                </div>

                <form id="avatar-form" action="{{ route('settings.avatar') }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3 flex-1">
                    @csrf
                    <input type="file" id="avatar-file" name="avatar" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="previewAvatar(this)">
                    @error('avatar')
                        <p class="text-xs text-critical">{{ $message }}</p>
                    @enderror
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button variant="secondary" size="sm" onclick="document.getElementById('avatar-file').click()" class="cursor-pointer">
                            Elegir imagen
                        </x-ui.button>
                        <button type="submit" id="avatar-save-btn"
                            class="hidden items-center justify-center gap-2 h-8 px-3 rounded-md bg-compliance border border-compliance text-white text-[13px] font-medium hover:opacity-90 transition-opacity cursor-pointer">
                            Guardar foto
                        </button>
                    </div>
                </form>
            </div>
        </x-ui.card>

        <x-ui.card padding="md" class="flex flex-col gap-5">
            <div class="flex flex-col gap-1">
                <h2 class="text-2xl tracking-tight">Información personal</h2>
                <p class="text-sm text-ink-muted">Actualiza tu nombre visible en la plataforma</p>
            </div>

            <form action="{{ route('settings.profile') }}" method="POST" class="flex flex-col gap-4 max-w-md">
                @csrf
                <div class="flex flex-col gap-1.5">
                    <label for="name" class="text-sm font-medium text-ink">Nombre</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        maxlength="100"
                        @class([
                            'bg-surface border rounded-md text-ink text-sm px-3.5 h-10 focus:outline-none focus:border-accent w-full transition-colors placeholder:text-ink-subtle',
                            'border-critical' => $errors->has('name'),
                            'border-line-strong' => $errors->missing('name'),
                        ])
                        placeholder="Tu nombre completo"
                    >
                    @error('name')
                        <p class="text-xs text-critical">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="email-display" class="text-sm font-medium text-ink-muted flex items-center gap-2">
                        <span>Correo electrónico</span>
                        <x-ui.badge tone="neutral">Solo lectura</x-ui.badge>
                    </label>
                    <input
                        type="email"
                        id="email-display"
                        value="{{ $user->email }}"
                        disabled
                        class="bg-subtle border border-line rounded-md text-ink-muted text-sm px-3.5 h-10 w-full cursor-not-allowed"
                    >
                </div>

                <div class="pt-1">
                    <x-ui.button type="submit" class="cursor-pointer">
                        Guardar cambios
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    {{-- TAB: SEGURIDAD --}}
    <div id="tab-security" class="settings-tab hidden flex-col gap-6">
        <x-ui.card padding="md" class="flex flex-col gap-5">
            <div class="flex flex-col gap-1">
                <h2 class="text-2xl tracking-tight">Cambiar contraseña</h2>
                <p class="text-sm text-ink-muted">Usa una contraseña de al menos 8 caracteres</p>
            </div>

            <form action="{{ route('settings.password') }}" method="POST" class="flex flex-col gap-4 max-w-md">
                @csrf

                <div class="flex flex-col gap-1.5">
                    <label for="current_password" class="text-sm font-medium text-ink">Contraseña actual</label>
                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        autocomplete="current-password"
                        @class([
                            'bg-surface border rounded-md text-ink text-sm px-3.5 h-10 focus:outline-none focus:border-accent w-full transition-colors placeholder:text-ink-subtle',
                            'border-critical' => $errors->has('current_password'),
                            'border-line-strong' => $errors->missing('current_password'),
                        ])
                        placeholder="••••••••"
                    >
                    @error('current_password')
                        <p class="text-xs text-critical">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="password" class="text-sm font-medium text-ink">Nueva contraseña</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="new-password"
                        @class([
                            'bg-surface border rounded-md text-ink text-sm px-3.5 h-10 focus:outline-none focus:border-accent w-full transition-colors placeholder:text-ink-subtle',
                            'border-critical' => $errors->has('password'),
                            'border-line-strong' => $errors->missing('password'),
                        ])
                        placeholder="••••••••"
                    >
                    @error('password')
                        <p class="text-xs text-critical">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="password_confirmation" class="text-sm font-medium text-ink">Confirmar nueva contraseña</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        autocomplete="new-password"
                        class="bg-surface border border-line-strong rounded-md text-ink text-sm px-3.5 h-10 focus:outline-none focus:border-accent w-full transition-colors placeholder:text-ink-subtle"
                        placeholder="••••••••"
                    >
                </div>

                <div class="pt-1">
                    <x-ui.button type="submit" class="cursor-pointer">
                        Actualizar contraseña
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    {{-- TAB: APARIENCIA --}}
    <div id="tab-appearance" class="settings-tab hidden flex-col gap-6">
        <x-ui.card padding="md" class="flex flex-col gap-5">
            <div class="flex flex-col gap-1">
                <h2 class="text-2xl tracking-tight">Apariencia</h2>
                <p class="text-sm text-ink-muted">Personaliza el aspecto visual de la plataforma</p>
            </div>

            <div class="flex flex-col gap-3">
                <div class="flex items-center justify-between p-4 bg-canvas border border-line rounded-md">
                    <div class="flex flex-col gap-0.5">
                        <span class="text-sm font-medium text-ink">Tema de color</span>
                        <span class="text-xs text-ink-muted">Editorial claro (alabastro)</span>
                    </div>
                    <x-ui.badge tone="neutral">Próximamente</x-ui.badge>
                </div>

                <div class="flex items-center justify-between p-4 bg-canvas border border-line rounded-md">
                    <div class="flex flex-col gap-0.5">
                        <span class="text-sm font-medium text-ink">Idioma de la interfaz</span>
                        <span class="text-xs text-ink-muted">Español · English · Português</span>
                    </div>
                    <x-ui.badge tone="neutral">Próximamente</x-ui.badge>
                </div>

                <div class="flex items-center justify-between p-4 bg-canvas border border-line rounded-md">
                    <div class="flex flex-col gap-0.5">
                        <span class="text-sm font-medium text-ink">Densidad del panel</span>
                        <span class="text-xs text-ink-muted">Compacto · Normal · Espacioso</span>
                    </div>
                    <x-ui.badge tone="neutral">Próximamente</x-ui.badge>
                </div>
            </div>
        </x-ui.card>
    </div>

    {{-- TAB: CUENTA --}}
    <div id="tab-account" class="settings-tab hidden flex-col gap-6">

        <x-ui.card padding="md" class="flex flex-col gap-4">
            <h2 class="text-2xl tracking-tight">Información de cuenta</h2>
            <div class="grid sm:grid-cols-2 gap-3.5">
                <div class="flex flex-col gap-1 p-4 bg-canvas border border-line rounded-md">
                    <span class="text-xs text-ink-subtle">Usuario</span>
                    <span class="font-mono text-sm font-medium text-ink">{{ $user->email }}</span>
                </div>
                <div class="flex flex-col gap-1 p-4 bg-canvas border border-line rounded-md">
                    <span class="text-xs text-ink-subtle">Miembro desde</span>
                    <span class="font-mono text-sm font-medium text-ink">{{ $user->created_at->format('d/m/Y') }}</span>
                </div>
                <div class="flex flex-col gap-1 p-4 bg-canvas border border-line rounded-md">
                    <span class="text-xs text-ink-subtle">Organización</span>
                    <span class="text-sm font-medium text-ink">{{ $user->organization?->name ?? 'Sin organización' }}</span>
                </div>
                <div class="flex flex-col gap-1 p-4 bg-canvas border border-line rounded-md">
                    <span class="text-xs text-ink-subtle">Plan activo</span>
                    @php
                        $settingsPlanSlug = $user->organization?->currentPlanSlug() ?? 'free';
                        $settingsPlanName = config("billing.plans.{$settingsPlanSlug}.name", 'Free');
                    @endphp
                    <span class="text-sm font-medium text-ink">{{ $settingsPlanName }}</span>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card padding="md" class="border-critical/30 flex flex-col gap-5">
            <div class="flex flex-col gap-1">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-critical shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <h2 class="text-2xl tracking-tight text-critical">Zona de peligro</h2>
                </div>
                <p class="text-sm text-ink-muted">
                    Esta acción es <strong class="font-semibold text-critical">permanente e irreversible</strong>.
                    Se eliminarán tu cuenta, organización, todos los documentos y análisis asociados.
                </p>
            </div>

            <div class="border border-critical/25 bg-critical-soft/50 rounded-md p-5 flex flex-col gap-4">
                <div class="flex flex-col gap-1.5">
                    <h3 class="text-sm font-semibold text-critical">Eliminar cuenta permanentemente</h3>
                    <ul class="text-xs text-ink-muted flex flex-col gap-1 list-disc ml-4">
                        <li>Se eliminará tu organización y todos sus datos</li>
                        <li>Se eliminarán todos tus documentos del almacenamiento</li>
                        <li>Se cancelarán todos los análisis pendientes</li>
                        <li>No podrás recuperar ningún dato</li>
                    </ul>
                </div>

                <form id="delete-account-form" action="{{ route('settings.delete') }}" method="POST" class="flex flex-col gap-3">
                    @csrf
                    @method('DELETE')
                    <div class="flex flex-col gap-1.5">
                        <label for="confirmation" class="text-xs font-medium text-ink">
                            Escribe <span class="font-mono font-semibold text-critical">ELIMINAR</span> para confirmar
                        </label>
                        <input
                            type="text"
                            id="confirmation"
                            name="confirmation"
                            autocomplete="off"
                            @class([
                                'bg-surface border rounded-md text-ink text-sm font-mono px-3.5 h-10 focus:outline-none focus:border-critical w-full max-w-xs transition-colors',
                                'border-critical' => $errors->has('confirmation'),
                                'border-line-strong' => $errors->missing('confirmation'),
                            ])
                            placeholder="ELIMINAR"
                        >
                        @error('confirmation')
                            <p class="text-xs text-critical">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        id="delete-account-btn"
                        disabled
                        class="inline-flex items-center gap-2 h-10 px-4 rounded-md bg-surface border border-critical/25 text-sm font-medium text-critical/40 cursor-not-allowed transition-colors w-fit"
                        onclick="return confirm('¿Estás completamente seguro? Esta acción no se puede deshacer.')">
                        Eliminar mi cuenta
                    </button>
                </form>
            </div>
        </x-ui.card>
    </div>

</div>
@endsection

@push('scripts')
<script>
const TAB_ACTIVE   = 'border-accent text-accent';
const TAB_INACTIVE = 'border-transparent text-ink-muted hover:text-ink';

function switchTab(key) {
    document.querySelectorAll('.settings-tab').forEach(el => {
        el.classList.add('hidden');
        el.classList.remove('flex');
    });
    document.querySelectorAll('.settings-tab-btn').forEach(btn => {
        btn.classList.remove(...TAB_ACTIVE.split(' '));
        btn.classList.add(...TAB_INACTIVE.split(' '));
    });

    const tab = document.getElementById('tab-' + key);
    const btn = document.getElementById('tab-btn-' + key);
    if (tab) {
        tab.classList.remove('hidden');
        tab.classList.add('flex');
    }
    if (btn) {
        btn.classList.remove(...TAB_INACTIVE.split(' '));
        btn.classList.add(...TAB_ACTIVE.split(' '));
    }

    const url = new URL(window.location);
    url.searchParams.set('tab', key);
    history.replaceState({}, '', url);
}

(function () {
    const params = new URLSearchParams(window.location.search);
    switchTab(params.get('tab') || 'profile');
})();

function previewAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        const existing = document.getElementById('avatar-preview');
        const initials  = document.getElementById('avatar-preview-initials');
        if (existing) {
            existing.src = e.target.result;
        } else if (initials) {
            const img = document.createElement('img');
            img.id        = 'avatar-preview';
            img.src       = e.target.result;
            img.alt       = 'Vista previa';
            img.className = 'w-24 h-24 rounded-full object-cover border border-line';
            initials.replaceWith(img);
        }
        const saveBtn = document.getElementById('avatar-save-btn');
        if (saveBtn) {
            saveBtn.classList.remove('hidden');
            saveBtn.classList.add('inline-flex');
        }
    };
    reader.readAsDataURL(input.files[0]);
}

const confirmInput = document.getElementById('confirmation');
const deleteBtn    = document.getElementById('delete-account-btn');

if (confirmInput && deleteBtn) {
    confirmInput.addEventListener('input', () => {
        const valid = confirmInput.value === 'ELIMINAR';
        deleteBtn.disabled = !valid;
        if (valid) {
            deleteBtn.className = 'inline-flex items-center gap-2 h-10 px-4 rounded-md bg-critical hover:opacity-90 border border-critical text-sm font-medium text-white transition-opacity w-fit cursor-pointer';
        } else {
            deleteBtn.className = 'inline-flex items-center gap-2 h-10 px-4 rounded-md bg-surface border border-critical/25 text-sm font-medium text-critical/40 cursor-not-allowed transition-colors w-fit';
        }
    });
}

setTimeout(() => {
    document.getElementById('flash-success')?.remove();
    document.getElementById('flash-error')?.remove();
}, 5000);
</script>
@endpush
