<!DOCTYPE html>
<html lang="es">
<head>
    @section('title', 'Iniciar Sesión — Auditor-IA')
    @section('meta_description', 'Inicia sesión en Auditor-IA para comenzar a analizar tus contratos legales.')
    @include('layouts.partials.head')
</head>
<body class="bg-canvas text-ink font-sans antialiased min-h-screen flex items-center justify-center p-4 py-12">

    <div class="w-full max-w-md bg-surface border border-line rounded-lg p-8 md:p-10 flex flex-col gap-7">

        <div class="flex flex-col gap-5">
            <a href="{{ route('landing') }}" class="inline-flex items-center self-start rounded-md" aria-label="Auditor-IA, inicio">
                <x-ui.wordmark variant="brown" />
            </a>

            <div class="flex flex-col gap-1.5">
                <h1 id="login-title" class="text-3xl leading-tight">Bienvenido</h1>
                <p class="text-sm text-ink-muted">Analiza contratos con IA antes de firmar.</p>
            </div>
        </div>

        <div class="flex flex-col gap-5">
            @if (config('features.google_oauth_enabled'))
                <button type="button" class="w-full h-11 px-4 bg-surface border border-line-strong hover:bg-subtle rounded-md text-sm font-medium text-ink flex items-center justify-center gap-3 transition-colors cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                        <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                        <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" fill="#FBBC05"/>
                        <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" fill="#EA4335"/>
                    </svg>
                    Continuar con Google
                </button>

                <div class="relative flex items-center justify-center">
                    <div class="absolute inset-0 flex items-center" aria-hidden="true">
                        <div class="w-full border-t border-line"></div>
                    </div>
                    <span class="relative bg-surface px-3 text-xs text-ink-subtle">o</span>
                </div>
            @endif

            <form action="{{ route('login.store') }}" method="POST" class="flex flex-col gap-4">
                @csrf
                @if(session('error') || $errors->any())
                    <div class="bg-critical-soft border border-critical/25 text-critical rounded-md px-4 py-3 text-sm">
                        {{ session('error') ?? $errors->first() }}
                    </div>
                @endif

                @if (config('features.demo_credentials_visible'))
                    <div class="bg-subtle border border-line rounded-md p-4 text-xs text-ink-muted leading-relaxed">
                        <p class="font-semibold text-ink mb-1">Cuentas de prueba</p>
                        <p>Free: <span class="font-mono text-ink">free@auditor-ia.test</span></p>
                        <p>Pro: <span class="font-mono text-ink">pro@auditor-ia.test</span></p>
                        <p class="mt-1">Contraseña: <span class="font-mono text-ink">password</span></p>
                    </div>
                @endif

                <div class="flex flex-col gap-1.5">
                    <label for="email" class="text-sm font-medium text-ink">Correo electrónico</label>
                    <input type="email" id="email" name="email" required placeholder="pro@auditor-ia.test" value="{{ old('email') }}"
                           class="w-full h-11 px-3.5 bg-surface border border-line-strong rounded-md text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none transition-colors" />
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="password" class="text-sm font-medium text-ink">Contraseña</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••"
                           class="w-full h-11 px-3.5 bg-surface border border-line-strong rounded-md text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none transition-colors" />
                </div>

                <x-ui.button type="submit" size="lg" class="w-full mt-1">Iniciar sesión</x-ui.button>
            </form>
        </div>

        <div class="flex flex-col gap-2 text-center text-sm text-ink-muted border-t border-line pt-5">
            @if (config('features.registration_enabled'))
                <p>
                    ¿No tienes cuenta? <a href="{{ route('register') }}" class="text-accent font-medium hover:underline underline-offset-4">Regístrate gratis</a>
                </p>
            @endif
            <p class="text-xs text-ink-subtle">
                Al ingresar{{ config('features.registration_enabled') ? ' o registrarte' : '' }}, aceptas nuestros <a href="{{ route('terms') }}" class="text-ink-muted hover:text-ink underline underline-offset-4">Términos y Condiciones</a>.
            </p>
        </div>

    </div>

    <x-terms-popup-modal />

</body>
</html>
