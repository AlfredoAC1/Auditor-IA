@extends('layouts.guest')

@section('title', 'Página no encontrada — 404 | Auditor-IA')
@section('meta_description', 'La página o recurso al que intentas acceder en Auditor-IA no existe o ha sido movido.')

@section('content')
<div class="min-h-[calc(100vh-160px)] flex items-center justify-center py-16 px-6 bg-canvas">

    <div class="max-w-xl w-full text-center flex flex-col items-center gap-8">

        <x-ui.badge tone="risk" dot>Error 404 — Cláusula No Encontrada</x-ui.badge>

        <div class="flex flex-col items-center gap-4">
            <div class="font-serif text-[96px] sm:text-[128px] tracking-tight text-ink leading-none select-none">
                404
            </div>

            <div class="px-5 py-3.5 bg-surface border border-line rounded-lg flex items-center gap-3 text-left">
                <svg class="w-5 h-5 text-risk shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div>
                    <p class="text-xs font-semibold text-ink">Documento Inválido</p>
                    <p class="text-xs text-ink-muted">La ruta especificada no existe en el índice</p>
                </div>
            </div>
        </div>

        <div class="space-y-3 max-w-lg">
            <h1 class="text-2xl sm:text-3xl leading-tight">
                Parece que esta página se ha traspapelado
            </h1>
            <p class="text-sm text-ink-muted leading-relaxed">
                La ruta o documento al que intentas acceder no existe, ha sido trasladado o no dispones de los permisos necesarios dentro del tenant actual.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3 w-full sm:w-auto">
            <x-ui.button size="lg" :href="route('landing')" class="w-full sm:w-auto">
                Volver al Inicio
            </x-ui.button>
            <x-ui.button size="lg" variant="secondary" :href="($isStaticDemo ?? false) ? route('demo.dashboard') : route('dashboard')" class="w-full sm:w-auto">
                Ir al Panel de Control
            </x-ui.button>
            <x-ui.button size="lg" variant="ghost" :href="route('terms')" class="w-full sm:w-auto">
                Términos y Condiciones
            </x-ui.button>
        </div>

        <p class="p-4 bg-surface border border-line rounded-lg max-w-md text-xs text-ink-muted leading-relaxed">
            Si crees que esto es un error de la plataforma Auditor-IA, puedes volver al panel principal para revisar tus análisis activos.
        </p>

    </div>
</div>
@endsection
