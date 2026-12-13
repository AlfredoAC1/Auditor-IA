@extends('layouts.guest')

@section('title', 'Sesión Expirada — 419 | Auditor-IA')
@section('meta_description', 'La sesión o el token de seguridad CSRF ha expirado en Auditor-IA. Por favor, recarga la página e intenta nuevamente.')

@section('content')
<div class="min-h-[calc(100vh-160px)] flex items-center justify-center py-16 px-6 bg-canvas">

    <div class="max-w-xl w-full text-center flex flex-col items-center gap-8">

        <x-ui.badge tone="risk" dot>Error 419 — Sesión Expirada / Token CSRF Inválido</x-ui.badge>

        <div class="flex flex-col items-center gap-4">
            <div class="font-serif text-[96px] sm:text-[128px] tracking-tight text-ink leading-none select-none">
                419
            </div>

            <div class="px-5 py-3.5 bg-surface border border-line rounded-lg flex items-center gap-3 text-left">
                <svg class="w-5 h-5 text-risk shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div>
                    <p class="text-xs font-semibold text-ink">Tiempo de Sesión Agotado</p>
                    <p class="text-xs text-ink-muted">El token de autenticación del formulario ha caducado</p>
                </div>
            </div>
        </div>

        <div class="space-y-3 max-w-lg">
            <h1 class="text-2xl sm:text-3xl leading-tight">
                La sesión ha caducado por inactividad
            </h1>
            <p class="text-sm text-ink-muted leading-relaxed">
                Para proteger la integridad de tus documentos y la seguridad de la sesión, los tokens de validación expiran tras un periodo de inactividad. Por favor, vuelve a cargar la página o inicia sesión para continuar.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3 w-full sm:w-auto">
            <x-ui.button size="lg" onclick="window.location.reload()" class="w-full sm:w-auto cursor-pointer">
                Recargar Página
            </x-ui.button>
            <x-ui.button size="lg" variant="secondary" :href="route('login')" class="w-full sm:w-auto">
                Iniciar Sesión
            </x-ui.button>
            <x-ui.button size="lg" variant="ghost" :href="route('landing')" class="w-full sm:w-auto">
                Ir al Inicio
            </x-ui.button>
        </div>

        <p class="p-4 bg-surface border border-line rounded-lg max-w-md text-xs text-ink-muted leading-relaxed">
            Si vuelves a ver esta pantalla de error, intenta limpiar la caché de tu navegador o vuelve a iniciar sesión.
        </p>

    </div>
</div>
@endsection
