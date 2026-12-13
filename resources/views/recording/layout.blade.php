<!DOCTYPE html>
<html lang="es">
<head>
    @section('title', 'Auditor-IA — Escena de demostración')
    @include('layouts.partials.head')
    <style>
        /* Editorial virtual cursor driven by Playwright mouse events during recording */
        #demo-cursor {
            position: fixed;
            top: 0;
            left: 0;
            width: 18px;
            height: 18px;
            border-radius: 9999px;
            border: 1.5px solid #1C1917;
            background: rgba(120, 53, 15, 0.18);
            transform: translate3d(-100px, -100px, 0);
            pointer-events: none;
            z-index: 99999;
            transition: transform 90ms ease-out, background-color 120ms ease;
        }
        #demo-cursor.is-clicking {
            transform: translate3d(var(--cx, -100px), var(--cy, -100px), 0) scale(0.8);
            background: rgba(120, 53, 15, 0.45);
        }
        * {
            cursor: none !important;
        }
    </style>
</head>
<body class="bg-canvas text-ink font-sans antialiased h-screen overflow-hidden flex">
    {{-- Compact editorial sidebar --}}
    <aside class="w-56 bg-surface border-r border-line px-4 py-6 flex flex-col justify-between shrink-0">
        <div class="flex flex-col gap-7">
            <div class="px-2 py-1">
                <x-ui.wordmark size="sm" />
            </div>

            <nav class="flex flex-col gap-1" aria-label="Navegación">
                <span @class([
                    'flex items-center gap-2.5 px-3 py-2 rounded-md text-sm',
                    'bg-accent-soft text-accent font-medium border-l-2 border-accent' => ($activeNav ?? 'audit') === 'dashboard',
                    'text-ink-muted' => ($activeNav ?? 'audit') !== 'dashboard',
                ])>Dashboard Pro</span>
                <span @class([
                    'flex items-center gap-2.5 px-3 py-2 rounded-md text-sm',
                    'bg-accent-soft text-accent font-medium border-l-2 border-accent' => ($activeNav ?? 'audit') === 'audit',
                    'text-ink-muted' => ($activeNav ?? 'audit') !== 'audit',
                ])>Auditoría Legal</span>
                <span class="flex items-center gap-2.5 px-3 py-2 rounded-md text-sm text-ink-muted">Cláusulas</span>
                <span @class([
                    'flex items-center gap-2.5 px-3 py-2 rounded-md text-sm',
                    'bg-accent-soft text-accent font-medium border-l-2 border-accent' => ($activeNav ?? 'audit') === 'context',
                    'text-ink-muted' => ($activeNav ?? 'audit') !== 'context',
                ])>Anexos y Contexto</span>
            </nav>

            <div class="pt-4 border-t border-line flex flex-col gap-1.5">
                <span class="text-xs font-medium text-ink-subtle px-2">Expediente activo</span>
                <span class="px-2 py-1.5 rounded-md bg-subtle text-xs text-ink font-medium truncate">
                    {{ $contract['filename'] }}
                </span>
            </div>
        </div>

        <div class="pt-4 border-t border-line flex items-center gap-2.5 px-1">
            <div class="w-8 h-8 rounded-full bg-subtle border border-line flex items-center justify-center text-xs font-medium text-ink">
                {{ $user['initials'] }}
            </div>
            <div class="flex flex-col min-w-0">
                <span class="text-xs font-medium text-ink truncate">{{ $user['name'] }}</span>
                <span class="text-[11px] text-accent">Plan Pro</span>
            </div>
        </div>
    </aside>

    {{-- Scene stage --}}
    <main class="flex-1 h-screen overflow-hidden bg-canvas flex flex-col">
        @yield('scene')
    </main>

    <div id="demo-cursor" aria-hidden="true"></div>

    <script>
        (() => {
            const cursor = document.getElementById('demo-cursor');
            if (!cursor) return;
            window.addEventListener('mousemove', (e) => {
                cursor.style.setProperty('--cx', `${e.clientX - 9}px`);
                cursor.style.setProperty('--cy', `${e.clientY - 9}px`);
                cursor.style.transform = `translate3d(${e.clientX - 9}px, ${e.clientY - 9}px, 0)`;
            }, { passive: true });
            window.addEventListener('mousedown', () => cursor.classList.add('is-clicking'));
            window.addEventListener('mouseup', () => cursor.classList.remove('is-clicking'));
        })();
    </script>

    @stack('scene-scripts')
</body>
</html>
