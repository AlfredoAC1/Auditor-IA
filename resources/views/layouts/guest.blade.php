<!DOCTYPE html>
<html lang="es">
<head>
    @include('layouts.partials.head')
</head>
<body class="bg-canvas text-ink font-sans antialiased min-h-screen flex flex-col">

    <header class="w-full border-b border-line bg-canvas/95 sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between gap-6">
            <a href="{{ route('landing') }}" class="inline-flex items-center rounded-md" aria-label="Auditor-IA, inicio">
                <x-ui.wordmark />
            </a>

            <nav class="flex items-center gap-1 sm:gap-2" aria-label="Principal">
                <a href="{{ route('landing') }}#como-funciona" class="hidden md:inline-flex px-3 py-2 text-sm text-ink-muted hover:text-ink transition-colors">Cómo funciona</a>
                <a href="{{ route('landing') }}#seguridad" class="hidden md:inline-flex px-3 py-2 text-sm text-ink-muted hover:text-ink transition-colors">Seguridad</a>
                <a href="{{ route('landing') }}#planes" class="hidden sm:inline-flex px-3 py-2 text-sm text-ink-muted hover:text-ink transition-colors">Planes</a>
                <span class="hidden sm:block w-px h-5 bg-line mx-2" aria-hidden="true"></span>
                @if ($isStaticDemo ?? false)
                    <x-ui.button :href="route('demo.dashboard')" size="sm">Ir al Demo Pro</x-ui.button>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-2 text-sm text-ink-muted hover:text-ink transition-colors">Iniciar sesión</a>
                    @if (config('features.registration_enabled'))
                        <x-ui.button :href="route('register')" size="sm">Comenzar gratis</x-ui.button>
                    @else
                        <x-ui.button :href="route('login')" size="sm">Acceder</x-ui.button>
                    @endif
                @endif
            </nav>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="border-t border-line bg-canvas">
        <div class="max-w-6xl mx-auto px-6 py-12 grid gap-8 md:grid-cols-[1.4fr_1fr] items-start">
            <div class="flex flex-col gap-4">
                <x-ui.wordmark size="sm" variant="brown" />
                <p class="text-sm text-ink-muted max-w-sm leading-relaxed">
                    Auditoría contractual asistida por inteligencia artificial, con trazabilidad completa y aislamiento por organización.
                </p>
            </div>
            <div class="flex flex-col gap-3 md:items-end text-sm text-ink-muted">
                <a href="{{ route('terms') }}" class="hover:text-ink underline underline-offset-4 decoration-line-strong transition-colors">Términos y Condiciones</a>
                <p class="text-xs text-ink-subtle md:text-right max-w-xs">No constituye asesoría legal. Consulta siempre con un abogado habilitado.</p>
            </div>
        </div>
        <div class="border-t border-line">
            <p class="max-w-6xl mx-auto px-6 py-5 text-xs text-ink-subtle">&copy; {{ date('Y') }} Auditor-IA. Todos los derechos reservados.</p>
        </div>
    </footer>

    <x-terms-popup-modal />

</body>
</html>
