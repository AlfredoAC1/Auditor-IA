<!DOCTYPE html>
<html lang="es">
<head>
    @include('layouts.partials.head')
</head>
<body class="bg-canvas text-ink font-sans antialiased min-h-screen md:h-screen flex flex-col md:flex-row overflow-x-hidden md:overflow-y-hidden">

    @php
        $demoUser = \App\Support\Demo\StaticDemoDataset::user();
        $recentDocs = \App\Support\Demo\StaticDemoDataset::documents();
        $firstDoc = $recentDocs[0] ?? null;
        $activeSection = $activeSection ?? 'dashboard';
    @endphp

    <!-- Static Demo Sidebar -->
    <aside class="w-full md:w-64 md:h-screen md:sticky md:top-0 bg-surface flex flex-col justify-between border-b md:border-b-0 md:border-r border-line px-4 py-6 shrink-0">
        <div class="flex flex-col gap-7 overflow-y-auto flex-1 min-h-0">
            <a href="{{ route('landing') }}" class="inline-flex items-center px-2 py-1 rounded-md self-start" aria-label="Auditor-IA, inicio">
                <x-ui.wordmark size="sm" />
            </a>

            <nav class="flex flex-col gap-1" aria-label="Menú principal demo">
                <a href="{{ route('demo.dashboard') }}"
                   @class([
                       'flex items-center gap-3 px-3 py-2 rounded-md text-sm transition-colors',
                       'bg-accent-soft text-accent font-medium border-l-2 border-accent' => $activeSection === 'dashboard',
                       'text-ink-muted hover:text-ink hover:bg-subtle' => $activeSection !== 'dashboard',
                   ])>
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z" />
                    </svg>
                    Dashboard Pro
                </a>

                @if($firstDoc)
                    <a href="{{ route('demo.analysis.show', $firstDoc['slug']) }}"
                       @class([
                           'flex items-center gap-3 px-3 py-2 rounded-md text-sm transition-colors',
                           'bg-accent-soft text-accent font-medium border-l-2 border-accent' => $activeSection === 'analysis',
                           'text-ink-muted hover:text-ink hover:bg-subtle' => $activeSection !== 'analysis',
                       ])>
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                        Auditoría de Prueba
                    </a>
                @endif

                <a href="{{ route('landing') }}#planes"
                   class="flex items-center gap-3 px-3 py-2 rounded-md text-sm text-ink-muted hover:text-ink hover:bg-subtle transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.907c.961 0 1.36 1.246.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.773-.564-.373-1.81.588-1.81h4.907a1 1 0 00.95-.69l1.519-4.674z" />
                    </svg>
                    Planes
                </a>

                <a href="{{ route('landing') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-md text-sm text-ink-muted hover:text-ink hover:bg-subtle transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Landing Page
                </a>
            </nav>

            <!-- Recents List Section -->
            <div id="sidebar-recents" class="flex flex-col gap-2.5 pt-4 border-t border-line">
                <span class="text-xs font-medium text-ink-subtle px-3">Documentos de Prueba</span>
                <div class="flex flex-col gap-0.5">
                    @foreach($recentDocs as $rDoc)
                        <a href="{{ route('demo.analysis.show', $rDoc['slug']) }}"
                           class="flex items-center gap-2 px-3 py-1.5 rounded-md text-xs text-ink-muted hover:text-ink hover:bg-subtle transition-colors truncate"
                           title="{{ $rDoc['original_filename'] }}">
                            <svg class="w-3.5 h-3.5 text-ink-subtle shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span class="truncate">{{ $rDoc['original_filename'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Demo User Profile Card -->
        <div class="mt-6 pt-4 border-t border-line flex items-center justify-between px-2">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-full bg-subtle border border-line flex items-center justify-center text-ink text-xs font-medium shrink-0">
                    {{ $demoUser['initials'] }}
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-sm font-medium text-ink truncate">{{ $demoUser['name'] }}</span>
                    <span class="text-xs text-accent font-medium">Plan {{ $demoUser['plan_name'] }} (Demo)</span>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 flex flex-col md:h-screen overflow-y-auto bg-canvas border-t md:border-t-0 md:border-l border-line">
        <div class="bg-risk-soft border-b border-line px-6 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-ink">
            <div class="flex items-center gap-2">
                <span class="w-1.5 h-1.5 rounded-full bg-risk shrink-0" aria-hidden="true"></span>
                <span>
                    <strong class="font-semibold">Modo Demostración Estático (Vercel):</strong>
                    Solo lectura · Datos de prueba locales · Sin conexión a APIs IA, PostgreSQL ni almacenamiento externo.
                </span>
            </div>
            <a href="{{ route('landing') }}" class="text-accent font-medium hover:underline underline-offset-4 shrink-0 self-start sm:self-auto">
                Volver al inicio
            </a>
        </div>

        @yield('content')
    </main>

    @stack('scripts')

</body>
</html>
