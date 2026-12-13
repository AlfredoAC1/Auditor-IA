@extends('layouts.app')

@section('title', 'Panel de Administración - Auditor-IA')

@section('content')
<div class="p-6 md:p-8 lg:p-10 flex flex-col gap-8 max-w-7xl mx-auto w-full">

    <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-5 border-b border-line">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-3xl tracking-tight">Panel de Administración</h1>
                <x-ui.badge tone="accent">SUPERADMIN</x-ui.badge>
            </div>
            <p class="text-sm text-ink-muted">Control global de usuarios, consumo de tokens, métricas de análisis y soporte</p>
        </div>

        <div class="flex items-center gap-2.5">
            <x-ui.button size="sm" :href="route('admin.users.create')">
                Nuevo Usuario / Admin
            </x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('admin.tickets.index')">
                Tickets
                @if($stats['new_tickets_count'] > 0)
                    <span class="px-1.5 py-0.5 rounded bg-risk-soft text-risk text-[11px] font-mono font-medium">
                        {{ $stats['new_tickets_count'] }}
                    </span>
                @endif
            </x-ui.button>
        </div>
    </header>

    @if(session('success'))
        <div class="bg-compliance-soft border border-compliance/20 text-compliance rounded-md px-4 py-3 text-sm flex items-center gap-2.5">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
        <x-ui.card padding="sm" class="flex flex-col justify-between gap-2">
            <span class="text-xs font-medium text-ink-muted">Usuarios</span>
            <div class="font-serif text-3xl text-ink">{{ number_format($stats['total_users']) }}</div>
            <a href="{{ route('admin.users.index') }}" class="text-xs text-accent hover:underline underline-offset-4">Gestionar usuarios &rarr;</a>
        </x-ui.card>

        <x-ui.card padding="sm" class="flex flex-col justify-between gap-2">
            <span class="text-xs font-medium text-ink-muted">Organizaciones</span>
            <div class="font-serif text-3xl text-ink">{{ number_format($stats['total_organizations']) }}</div>
            <a href="{{ route('admin.organizations.index') }}" class="text-xs text-accent hover:underline underline-offset-4">Ver tenants &rarr;</a>
        </x-ui.card>

        <x-ui.card padding="sm" class="flex flex-col justify-between gap-2">
            <span class="text-xs font-medium text-ink-muted">Análisis Totales</span>
            <div class="font-serif text-3xl text-ink">{{ number_format($stats['total_analyses']) }}</div>
            <a href="{{ route('admin.analyses.index') }}" class="text-xs text-accent hover:underline underline-offset-4">Ver auditoría &rarr;</a>
        </x-ui.card>

        <x-ui.card padding="sm" class="flex flex-col justify-between gap-2">
            <span class="text-xs font-medium text-ink-muted">Tokens IA</span>
            <div class="font-serif text-3xl text-ink truncate" title="{{ number_format($stats['total_tokens']) }}">
                {{ $stats['total_tokens'] >= 1000000 ? number_format($stats['total_tokens'] / 1000000, 2) . 'M' : number_format($stats['total_tokens'] / 1000, 1) . 'k' }}
            </div>
            <span class="text-xs text-ink-subtle">In/Out combinados</span>
        </x-ui.card>

        <x-ui.card padding="sm" class="flex flex-col justify-between gap-2 col-span-2 md:col-span-1">
            <span class="text-xs font-medium text-ink-muted">Tickets Bug</span>
            <div class="flex items-baseline gap-2">
                <span class="font-serif text-3xl text-risk">{{ $stats['new_tickets_count'] }}</span>
                <span class="text-xs text-ink-subtle">nuevos / {{ $stats['resolved_tickets_count'] }} resueltos</span>
            </div>
            <a href="{{ route('admin.tickets.index') }}" class="text-xs text-accent hover:underline underline-offset-4">Revisar tickets &rarr;</a>
        </x-ui.card>
    </div>

    {{-- Graphs Row 1 --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-ui.card padding="md" class="lg:col-span-2 flex flex-col gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-line pb-3">
                <div>
                    <h2 class="text-xl tracking-tight">Tendencia de Consumo de Tokens (Últimos 14 días)</h2>
                    <p class="text-xs text-ink-muted">Desglose diario de tokens de entrada (prompt) y salida (completado)</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-ink-muted">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-ink inline-block"></span> Total</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-accent inline-block"></span> Entrada</span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-risk inline-block"></span> Salida</span>
                </div>
            </div>
            <div class="h-64 sm:h-72 w-full relative">
                <canvas id="tokenTrendChart"></canvas>
            </div>
        </x-ui.card>

        <x-ui.card padding="md" class="flex flex-col gap-4">
            <div class="border-b border-line pb-3">
                <h2 class="text-xl tracking-tight">Tipos de Análisis</h2>
                <p class="text-xs text-ink-muted">Distribución de modalidades solicitadas</p>
            </div>
            <div class="h-64 sm:h-72 w-full relative flex items-center justify-center">
                <canvas id="analysisTypeChart"></canvas>
            </div>
        </x-ui.card>
    </div>

    {{-- Graphs Row 2 --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-ui.card padding="md" class="flex flex-col gap-4">
            <div class="border-b border-line pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-xl tracking-tight">Análisis por Usuario (Top Activos)</h2>
                    <p class="text-xs text-ink-muted">Cantidad de documentos procesados por usuario</p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="text-xs text-accent hover:underline underline-offset-4">Ver todos</a>
            </div>
            <div class="h-64 sm:h-72 w-full relative">
                <canvas id="analysesPerUserChart"></canvas>
            </div>
        </x-ui.card>

        <x-ui.card padding="md" class="flex flex-col gap-4">
            <div class="border-b border-line pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-xl tracking-tight">Consumo de Tokens por Usuario</h2>
                    <p class="text-xs text-ink-muted">Usuarios con mayor impacto en cuota LLM</p>
                </div>
                <a href="{{ route('admin.analyses.index') }}" class="text-xs text-accent hover:underline underline-offset-4">Auditar llamadas</a>
            </div>
            <div class="h-64 sm:h-72 w-full relative">
                <canvas id="tokensByUserChart"></canvas>
            </div>
        </x-ui.card>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    Chart.defaults.color = '#57534E';
    Chart.defaults.font.family = "'Inter Variable', ui-sans-serif, system-ui, sans-serif";
    Chart.defaults.font.size = 11;

    const gridStyle = {
        color: '#E5E2DC',
        borderColor: '#E5E2DC',
    };

    const tooltipStyle = {
        backgroundColor: '#FFFFFF',
        titleColor: '#1C1917',
        bodyColor: '#57534E',
        borderColor: '#E5E2DC',
        borderWidth: 1,
    };

    const trendCtx = document.getElementById('tokenTrendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: @json($tokenTrend['labels']),
                datasets: [
                    {
                        label: 'Total Tokens',
                        data: @json($tokenTrend['total_tokens']),
                        borderColor: '#1C1917',
                        backgroundColor: 'rgba(28, 25, 23, 0.06)',
                        fill: true,
                        tension: 0.2,
                        borderWidth: 2,
                        pointBackgroundColor: '#1C1917',
                    },
                    {
                        label: 'Tokens Entrada',
                        data: @json($tokenTrend['input_tokens']),
                        borderColor: '#78350F',
                        backgroundColor: 'transparent',
                        borderDash: [4, 4],
                        borderWidth: 1.5,
                        pointRadius: 2,
                    },
                    {
                        label: 'Tokens Salida',
                        data: @json($tokenTrend['output_tokens']),
                        borderColor: '#B45309',
                        backgroundColor: 'transparent',
                        borderDash: [2, 2],
                        borderWidth: 1.5,
                        pointRadius: 2,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: { legend: { display: false }, tooltip: tooltipStyle },
                scales: {
                    x: { grid: gridStyle },
                    y: {
                        grid: gridStyle,
                        beginAtZero: true,
                        ticks: { callback: (v) => v >= 1000 ? (v / 1000) + 'k' : v }
                    }
                }
            }
        });
    }

    const typesCtx = document.getElementById('analysisTypeChart');
    if (typesCtx) {
        const typeLabels = Object.keys(@json($analysisTypes));
        const typeValues = Object.values(@json($analysisTypes));
        new Chart(typesCtx, {
            type: 'doughnut',
            data: {
                labels: typeLabels,
                datasets: [{
                    data: typeValues,
                    backgroundColor: [
                        '#1C1917',
                        '#78350F',
                        '#B45309',
                        '#166534',
                        '#78716C',
                        '#A8A29E'
                    ],
                    borderColor: '#FFFFFF',
                    borderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, padding: 8, font: { size: 11 } }
                    },
                    tooltip: tooltipStyle
                }
            }
        });
    }

    const userAnalysesCtx = document.getElementById('analysesPerUserChart');
    if (userAnalysesCtx) {
        const userAnalysesData = @json($analysesPerUser);
        new Chart(userAnalysesCtx, {
            type: 'bar',
            data: {
                labels: userAnalysesData.map(u => u.name || u.email),
                datasets: [{
                    label: 'Cantidad de Análisis',
                    data: userAnalysesData.map(u => u.count),
                    backgroundColor: '#78350F',
                    borderColor: '#5C280B',
                    borderWidth: 1,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: tooltipStyle },
                scales: {
                    x: { grid: gridStyle },
                    y: { grid: gridStyle, beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    }

    const userTokensCtx = document.getElementById('tokensByUserChart');
    if (userTokensCtx) {
        const userTokensData = @json($tokenUsageByUser);
        new Chart(userTokensCtx, {
            type: 'bar',
            data: {
                labels: userTokensData.map(u => u.name || u.email),
                datasets: [
                    {
                        label: 'Entrada',
                        data: userTokensData.map(u => u.input_tokens),
                        backgroundColor: '#1C1917',
                    },
                    {
                        label: 'Salida',
                        data: userTokensData.map(u => u.output_tokens),
                        backgroundColor: '#B45309',
                    }
                ]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 10, font: { size: 11 } } },
                    tooltip: tooltipStyle
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: gridStyle,
                        ticks: { callback: (v) => v >= 1000 ? (v / 1000) + 'k' : v }
                    },
                    y: { stacked: true, grid: gridStyle }
                }
            }
        });
    }
});
</script>
@endpush
