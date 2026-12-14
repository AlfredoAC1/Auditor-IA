<!DOCTYPE html>
<html lang="es">
<head>
    @section('title', 'Crear Cuenta — Auditor-IA')
    @section('meta_description', 'Crea tu cuenta en Auditor-IA para comenzar a auditar y analizar tus contratos legales con inteligencia artificial.')
    @include('layouts.partials.head')
</head>
<body class="bg-canvas text-ink font-sans antialiased min-h-screen flex items-center justify-center p-4 py-12">

    <div class="w-full max-w-md bg-surface border border-line rounded-lg p-8 md:p-10 flex flex-col gap-6 my-auto">

        <div class="flex flex-col gap-5">
            <a href="{{ route('landing') }}" class="inline-flex items-center self-start rounded-md" aria-label="Auditor-IA, inicio">
                <x-ui.wordmark variant="brown" />
            </a>

            <div class="flex flex-col gap-1.5">
                <h1 id="register-title" class="text-3xl leading-tight">Crea tu cuenta</h1>
                <p class="text-sm text-ink-muted">Comienza gratis con análisis impulsados por IA.</p>
            </div>
        </div>

        <div class="flex flex-col gap-5">
            @if ($errors->any())
                <div class="bg-critical-soft border border-critical/25 text-ink rounded-md p-4 text-sm">
                    <p class="font-semibold text-critical mb-1">Por favor corrige los siguientes errores:</p>
                    <ul class="list-disc list-inside space-y-1 text-ink-muted text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('register.store') }}" method="POST" class="flex flex-col gap-4">
                @csrf

                <div class="flex flex-col gap-1.5">
                    <label for="name" class="text-sm font-medium text-ink">
                        Nombre completo <span class="text-critical">*</span>
                    </label>
                    <input type="text" id="name" name="name" required placeholder="Ej. Constanza Silva" value="{{ old('name') }}"
                           @class([
                               'w-full h-11 px-3.5 bg-surface border rounded-md text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none transition-colors',
                               'border-critical' => $errors->has('name'),
                               'border-line-strong' => !$errors->has('name'),
                           ]) />
                    @error('name')
                        <span class="text-xs text-critical">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="email" class="text-sm font-medium text-ink">
                        Correo electrónico <span class="text-critical">*</span>
                    </label>
                    <input type="email" id="email" name="email" required placeholder="tu-correo@empresa.com" value="{{ old('email') }}"
                           @class([
                               'w-full h-11 px-3.5 bg-surface border rounded-md text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none transition-colors',
                               'border-critical' => $errors->has('email'),
                               'border-line-strong' => !$errors->has('email'),
                           ]) />
                    @error('email')
                        <span class="text-xs text-critical">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="organization_name" class="text-sm font-medium text-ink flex items-center justify-between">
                        <span>Organización o Estudio</span>
                        <span class="text-xs font-normal text-ink-subtle">Opcional</span>
                    </label>
                    <input type="text" id="organization_name" name="organization_name" placeholder="Ej. Silva & Asociados" value="{{ old('organization_name') }}"
                           @class([
                               'w-full h-11 px-3.5 bg-surface border rounded-md text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none transition-colors',
                               'border-critical' => $errors->has('organization_name'),
                               'border-line-strong' => !$errors->has('organization_name'),
                           ]) />
                    @error('organization_name')
                        <span class="text-xs text-critical">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="password" class="text-sm font-medium text-ink flex items-center justify-between">
                        <span>Contraseña <span class="text-critical">*</span></span>
                        <span class="text-xs font-normal text-ink-subtle">Mínimo 8 caracteres</span>
                    </label>
                    <input type="password" id="password" name="password" required placeholder="••••••••"
                           @class([
                               'w-full h-11 px-3.5 bg-surface border rounded-md text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none transition-colors',
                               'border-critical' => $errors->has('password'),
                               'border-line-strong' => !$errors->has('password'),
                           ]) />
                    @error('password')
                        <span class="text-xs text-critical">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="password_confirmation" class="text-sm font-medium text-ink">
                        Confirmar contraseña <span class="text-critical">*</span>
                    </label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required placeholder="••••••••"
                           class="w-full h-11 px-3.5 bg-surface border border-line-strong rounded-md text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none transition-colors" />
                </div>

                <div class="flex items-start gap-3 mt-1">
                    <input type="checkbox" id="terms" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required
                           class="mt-0.5 h-4 w-4 rounded border-line-strong accent-accent cursor-pointer" />
                    <label for="terms" class="text-xs text-ink-muted leading-relaxed cursor-pointer select-none">
                        Acepto los <a href="{{ route('terms') }}" class="text-ink font-medium underline underline-offset-4 hover:text-accent" target="_blank">Términos y Condiciones</a> del servicio de Auditor-IA.
                    </label>
                </div>
                @error('terms')
                    <span class="text-xs text-critical">{{ $message }}</span>
                @enderror

                <x-ui.button type="submit" size="lg" class="w-full mt-1">Crear cuenta gratis</x-ui.button>
            </form>
        </div>

        <div class="text-center text-sm text-ink-muted border-t border-line pt-5">
            ¿Ya tienes una cuenta? <a href="{{ route('login') }}" class="text-accent font-medium hover:underline underline-offset-4">Inicia sesión</a>
        </div>

    </div>

    <x-terms-popup-modal />

</body>
</html>
