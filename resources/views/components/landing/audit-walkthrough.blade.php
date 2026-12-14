@php
    $stepsJson = array_map(fn ($s) => [
        'key' => $s->key,
        'index' => $s->index,
        'title' => $s->title,
        'summary' => $s->summary,
        'citation' => $s->citation,
        'duration' => $s->durationSeconds,
        'hasVideo' => $s->hasVideo,
    ], $steps);
@endphp

<div
    x-data="auditWalkthrough(@js($stepsJson))"
    class="grid gap-8 lg:grid-cols-[0.88fr_1.12fr] lg:items-start"
>
    {{-- Desktop step selector (left column) --}}
    <div
        role="tablist"
        aria-label="Etapas del flujo de auditoría"
        class="order-2 lg:order-1 flex lg:flex-col gap-2 overflow-x-auto lg:overflow-visible pb-2 lg:pb-0"
    >
        @foreach ($steps as $idx => $step)
            <button
                type="button"
                role="tab"
                id="walkthrough-tab-{{ $step->key }}"
                x-ref="tab-{{ $idx }}"
                aria-controls="walkthrough-panel-{{ $step->key }}"
                :aria-selected="activeIndex === {{ $idx }} ? 'true' : 'false'"
                :tabindex="activeIndex === {{ $idx }} ? 0 : -1"
                @click="select({{ $idx }}, true)"
                @keydown="onKeydown($event, {{ $idx }})"
                :class="activeIndex === {{ $idx }}
                    ? 'bg-surface border-line border-l-2 border-l-accent text-ink'
                    : 'bg-transparent border-transparent hover:bg-surface/70 text-ink-muted'"
                class="group relative shrink-0 w-72 lg:w-full text-left px-5 py-4 border rounded-md transition-colors duration-150 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                <div class="flex items-baseline justify-between gap-3 mb-1.5">
                    <span class="flex items-baseline gap-2.5">
                        <span
                            class="font-mono text-xs"
                            :class="activeIndex === {{ $idx }} ? 'text-accent font-medium' : 'text-ink-subtle'"
                        >{{ $step->index }}</span>
                        <span class="font-serif text-xl leading-snug text-ink">{{ $step->title }}</span>
                    </span>
                </div>

                <p class="text-sm text-ink-muted leading-relaxed pl-7">{{ $step->summary }}</p>

                <p class="font-mono text-[11px] text-ink-subtle pl-7 mt-2">{{ $step->citation }}</p>

                <div
                    x-show="activeIndex === {{ $idx }}"
                    class="mt-3 ml-7 h-0.5 bg-line rounded-full overflow-hidden"
                    aria-hidden="true"
                >
                    <div
                        class="h-full bg-accent transition-[width] duration-150"
                        :style="`width: ${progress}%`"
                    ></div>
                </div>
            </button>
        @endforeach
    </div>

    {{-- Document viewport frame (right column on desktop, top on mobile) --}}
    <div
        class="order-1 lg:order-2 bg-surface border border-line rounded-lg overflow-hidden"
        @pointerdown="onPointerDown($event)"
        @pointerup="onPointerUp($event)"
    >
        {{-- Top document bar --}}
        <div class="flex items-center justify-between gap-4 px-5 py-3 border-b border-line bg-subtle/60">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="font-mono text-xs text-accent font-medium" x-text="activeStep?.index ?? '01'">01</span>
                <span class="text-xs font-medium text-ink truncate" aria-live="polite" x-text="activeStep?.title ?? ''">
                    {{ $steps[0]->title ?? '' }}
                </span>
            </div>
            <span class="font-mono text-[11px] text-ink-muted shrink-0" x-text="activeStep?.citation ?? ''">
                {{ $steps[0]->citation ?? '' }}
            </span>
        </div>

        {{-- Panels --}}
        <div class="relative aspect-[16/10] bg-canvas">
            @foreach ($steps as $idx => $step)
                <div
                    role="tabpanel"
                    id="walkthrough-panel-{{ $step->key }}"
                    aria-labelledby="walkthrough-tab-{{ $step->key }}"
                    x-show="activeIndex === {{ $idx }}"
                    @if ($idx !== 0) x-cloak @endif
                    class="absolute inset-0 w-full h-full"
                >
                    @if ($step->hasVideo)
                        <video
                            x-ref="video-{{ $idx }}"
                            class="w-full h-full object-cover"
                            muted
                            playsinline
                            preload="{{ $idx === 0 ? 'metadata' : 'none' }}"
                            @if ($step->poster) poster="{{ $step->poster }}" @endif
                            @timeupdate="onTimeUpdate({{ $idx }})"
                            @ended="onVideoEnded({{ $idx }})"
                        >
                            @if ($step->videoWebm)
                                <source src="{{ $step->videoWebm }}" type="video/webm">
                            @endif
                            @if ($step->videoMp4)
                                <source src="{{ $step->videoMp4 }}" type="video/mp4">
                            @endif
                        </video>

                        <button
                            type="button"
                            x-show="reducedMotion && !isPlaying"
                            x-cloak
                            @click="playExplicit()"
                            class="absolute bottom-4 right-4 h-9 px-3.5 rounded-md bg-surface border border-line-strong text-xs font-medium text-ink hover:bg-subtle shadow-hairline cursor-pointer"
                        >
                            Reproducir demostración
                        </button>
                    @elseif ($step->poster)
                        <img
                            src="{{ $step->poster }}"
                            alt="{{ $step->title }}"
                            class="w-full h-full object-cover"
                            loading="{{ $idx === 0 ? 'eager' : 'lazy' }}"
                        >
                    @else
                        {{-- Clean editorial fallback before media assets are generated --}}
                        <div class="w-full h-full p-8 md:p-10 flex flex-col justify-between bg-surface">
                            <div class="flex items-center justify-between border-b border-line pb-4">
                                <span class="font-mono text-xs text-ink-muted">Etapa {{ $step->index }} de {{ str_pad((string) count($steps), 2, '0', STR_PAD_LEFT) }}</span>
                                <x-ui.badge tone="accent">{{ $step->citation }}</x-ui.badge>
                            </div>
                            <div class="my-auto max-w-lg">
                                <h3 class="font-serif text-2xl md:text-3xl text-ink mb-3">{{ $step->title }}</h3>
                                <p class="text-sm md:text-base text-ink-muted leading-relaxed">{{ $step->summary }}</p>
                            </div>
                            <div class="flex items-center justify-between border-t border-line pt-4 text-xs text-ink-subtle">
                                <span class="inline-flex items-center gap-2">
                                    <x-ui.wordmark size="xs" icon-only variant="brown" />
                                    <span>Auditor-IA · Flujo verificado</span>
                                </span>
                                <span class="font-mono">{{ $step->key }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
