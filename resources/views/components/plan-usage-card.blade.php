@props([
    'planName',
    'planSlug',
    'documentsUsed',
    'documentsLimit',
    'analysesUsed',
    'analysesLimit',
    'storageUsedBytes',
    'storageLimitBytes',
])

@php
    $percent = fn (?int $used, ?int $limit): float => ($limit === null || $limit === 0) ? 0 : min(100, ($used / $limit) * 100);
    $formatStorage = function (int $bytes): string {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 1, ',', '.') . ' GB';
        }

        return number_format($bytes / 1048576, 0, ',', '.') . ' MB';
    };
    $limitLabel = fn (?int $limit, string $suffix = ''): string => $limit === null ? 'Ilimitado' : number_format($limit, 0, ',', '.') . $suffix;
    $badgeTone = match ($planSlug) {
        'pro', 'lifetime' => 'accent',
        default => 'neutral',
    };
@endphp

<x-ui.card id="plan-usage-card" padding="md" class="flex flex-col gap-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-line pb-4">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2.5">
                <h2 class="text-2xl tracking-tight">Tu plan</h2>
                <x-ui.badge :tone="$badgeTone">{{ $planName }}</x-ui.badge>
            </div>
            <p class="text-sm text-ink-muted">Uso del periodo actual · se renueva {{ $planSlug === 'free' ? 'semanalmente' : 'cada mes' }}</p>
        </div>
        @if ($planSlug !== 'lifetime')
            <x-ui.button size="sm" variant="secondary" :href="route('landing') . '#planes'" class="self-start sm:self-auto shrink-0">
                Mejorar plan
            </x-ui.button>
        @endif
    </div>

    <div class="grid sm:grid-cols-3 gap-6">
        <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between text-xs">
                <span class="text-ink-muted font-medium">Documentos</span>
                <span class="font-mono text-ink font-medium">{{ $documentsUsed }} / {{ $limitLabel($documentsLimit) }}</span>
            </div>
            <div class="h-2 rounded-full bg-subtle border border-line overflow-hidden">
                <div class="h-full bg-accent transition-all duration-150" style="width: {{ $percent($documentsUsed, $documentsLimit) }}%"></div>
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between text-xs">
                <span class="text-ink-muted font-medium">Análisis IA</span>
                <span class="font-mono text-ink font-medium">{{ $analysesUsed }} / {{ $limitLabel($analysesLimit) }}</span>
            </div>
            <div class="h-2 rounded-full bg-subtle border border-line overflow-hidden">
                <div class="h-full bg-accent transition-all duration-150" style="width: {{ $percent($analysesUsed, $analysesLimit) }}%"></div>
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between text-xs">
                <span class="text-ink-muted font-medium">Almacenamiento</span>
                <span class="font-mono text-ink font-medium">{{ $formatStorage($storageUsedBytes) }} / {{ $storageLimitBytes === null ? 'Ilimitado' : $formatStorage($storageLimitBytes) }}</span>
            </div>
            <div class="h-2 rounded-full bg-subtle border border-line overflow-hidden">
                <div class="h-full bg-accent transition-all duration-150" style="width: {{ $percent($storageUsedBytes, $storageLimitBytes) }}%"></div>
            </div>
        </div>
    </div>
</x-ui.card>
