@extends('layouts.guest')

@section('title', 'Auditor-IA — Auditoría contractual con rigor jurídico')
@section('meta_description', 'Sube contratos PDF o DOCX y obtén un análisis de cláusulas de riesgo, normativa chilena aplicable y acciones sugeridas, con trazabilidad completa.')

@section('content')

    {{-- Hero --}}
    <section class="border-b border-line">
        <div class="max-w-6xl mx-auto px-6 pt-20 pb-24 md:pt-28 md:pb-28 grid gap-16 lg:grid-cols-[1.05fr_1fr] items-center">
            <div class="flex flex-col gap-8">
                <p class="text-sm text-ink-muted flex items-center gap-3">
                    <span class="w-8 h-px bg-accent" aria-hidden="true"></span>
                    Auditoría contractual · Legislación chilena
                </p>

                <h1 class="text-[2.75rem] leading-[1.05] md:text-6xl md:leading-[1.02]">
                    Revise cada cláusula <em class="italic text-accent">antes</em> de firmar.
                </h1>

                <p class="text-lg text-ink-muted leading-relaxed max-w-xl">
                    Auditor-IA analiza contratos en PDF o DOCX, identifica cláusulas de riesgo con su fundamento legal
                    y propone acciones concretas. Cada documento queda aislado por organización y cada acción, registrada.
                </p>

                <div class="flex flex-col sm:flex-row gap-3">
                    <x-ui.button size="lg" :href="($isStaticDemo ?? false) ? route('demo.dashboard') : route('login')">
                        {{ ($isStaticDemo ?? false) ? 'Explorar Demo Pro' : 'Analizar mi primer contrato' }}
                    </x-ui.button>
                    <x-ui.button size="lg" variant="secondary" href="#como-funciona">Ver cómo funciona</x-ui.button>
                </div>

                <p class="text-xs text-ink-subtle">3 documentos gratis al mes · Sin tarjeta de crédito</p>
            </div>

            {{-- Document excerpt: shows precision instead of illustration --}}
            <figure class="relative" aria-label="Ejemplo de cláusula auditada">
                <div class="bg-surface border border-line rounded-lg">
                    <div class="flex items-center justify-between px-6 py-3.5 border-b border-line">
                        <span class="text-xs text-ink-muted">Contrato de Arrendamiento · Página 3 de 9</span>
                        <x-ui.badge tone="risk" dot>2 riesgos</x-ui.badge>
                    </div>
                    <div class="px-6 md:px-8 py-7 flex flex-col gap-5 text-[15px] leading-relaxed text-ink">
                        <p><span class="font-semibold">Cláusula Sexta.</span> <span class="text-ink-muted">El arrendatario se obliga a pagar la renta dentro de los primeros cinco días de cada mes, mediante transferencia electrónica.</span></p>
                        <p class="relative -mx-3 px-3 py-2 rounded-md bg-risk-soft border-l-2 border-risk">
                            <span class="font-semibold">Cláusula Séptima.</span>
                            El contrato se renovará automáticamente por períodos iguales y sucesivos, y el arrendatario
                            renuncia a solicitar la restitución de la garantía hasta transcurridos doce meses desde su término.
                        </p>
                        <p class="text-ink-muted">La parte arrendadora podrá ingresar al inmueble previo aviso de veinticuatro horas.</p>
                    </div>
                </div>
                <figcaption class="mt-4 lg:mt-0 lg:absolute lg:-bottom-10 lg:-left-10 lg:w-80 bg-surface border border-line rounded-lg p-5 shadow-hairline">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-medium text-risk">Riesgo alto</span>
                        <span class="font-mono text-[11px] text-ink-muted">Art. 1545 CC · Ley 18.101</span>
                    </div>
                    <p class="text-sm text-ink leading-snug">La renuncia anticipada a la restitución de la garantía desequilibra las obligaciones de las partes. Se sugiere acotar el plazo de devolución.</p>
                </figcaption>
            </figure>
        </div>
    </section>

    {{-- Credibility strip --}}
    <section class="border-b border-line bg-surface">
        <dl class="max-w-6xl mx-auto px-6 grid sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-line">
            @foreach ([
                ['Marco normativo', 'Código Civil, Ley 19.496, Ley 19.628 y Código del Trabajo.'],
                ['Trazabilidad', 'Cada carga, análisis y eliminación queda registrada.'],
                ['Confidencialidad', 'Almacenamiento privado y aislamiento por organización.'],
            ] as [$term, $description])
                <div class="py-8 sm:px-8 first:sm:pl-0 last:sm:pr-0">
                    <dt class="text-sm font-semibold text-ink mb-1">{{ $term }}</dt>
                    <dd class="text-sm text-ink-muted leading-relaxed">{{ $description }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- How it works: interactive walkthrough --}}
    <section id="como-funciona" class="scroll-mt-20 py-24 md:py-28 border-b border-line">
        <div class="max-w-6xl mx-auto px-6">
            <div class="max-w-2xl mb-14">
                <p class="text-sm text-ink-muted mb-4">Cómo funciona</p>
                <h2 class="text-4xl md:text-5xl leading-tight mb-5">Del borrador al criterio fundado.</h2>
                <p class="text-lg text-ink-muted leading-relaxed">Cuatro etapas, el mismo flujo que utiliza la plataforma con sus contratos.</p>
            </div>

            <x-landing.audit-walkthrough />
        </div>
    </section>

    {{-- Security & traceability --}}
    <section id="seguridad" class="scroll-mt-20 py-24 md:py-28 border-b border-line">
        <div class="max-w-6xl mx-auto px-6 grid gap-14 lg:grid-cols-[1fr_1.4fr]">
            <div>
                <p class="text-sm text-ink-muted mb-4">Seguridad y trazabilidad</p>
                <h2 class="text-4xl md:text-5xl leading-tight mb-5">Diseñado para documentos que no pueden filtrarse.</h2>
                <p class="text-ink-muted leading-relaxed">Sus contratos no se comercializan ni se utilizan para entrenar modelos públicos.</p>
            </div>
            <div class="grid sm:grid-cols-2 gap-px bg-line border border-line rounded-lg overflow-hidden">
                @foreach ([
                    ['Aislamiento multi-tenant', 'Cada consulta se acota a su organización. Ningún usuario accede a documentos de otra.'],
                    ['Almacenamiento privado', 'Los archivos se guardan fuera del directorio público y se sirven solo a usuarios autorizados.'],
                    ['Registro de auditoría', 'Cargas, análisis y eliminaciones quedan registradas con usuario, organización y fecha.'],
                    ['Procesamiento asíncrono', 'La extracción y el análisis se ejecutan en colas dedicadas; el estado de cada documento se actualiza en tiempo real.'],
                ] as [$title, $body])
                    <div class="bg-surface p-7">
                        <h3 class="text-[15px] mb-2">{{ $title }}</h3>
                        <p class="text-sm text-ink-muted leading-relaxed">{{ $body }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Pricing --}}
    <x-pricing-section />

    {{-- Final CTA --}}
    <section class="pb-24 md:pb-28">
        <div class="max-w-6xl mx-auto px-6">
            <x-ui.card padding="lg" class="md:p-14 grid gap-8 md:grid-cols-[1.5fr_auto] md:items-center">
                <div>
                    <h2 class="text-3xl md:text-4xl leading-tight mb-3">Proteja sus decisiones contractuales.</h2>
                    <p class="text-ink-muted max-w-xl">Comience gratis con 3 documentos al mes. Escale a Pro o Lifetime cuando necesite más capacidad.</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3">
                    @if ($isStaticDemo ?? false)
                        <x-ui.button size="lg" :href="route('demo.dashboard')">Ir al Dashboard Demo Pro</x-ui.button>
                    @else
                        @if (config('features.registration_enabled'))
                            <x-ui.button size="lg" :href="route('register')">Crear cuenta gratis</x-ui.button>
                        @endif
                        <x-ui.button size="lg" :variant="config('features.registration_enabled') ? 'secondary' : 'primary'" :href="route('dashboard')">Ir al panel</x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </div>
    </section>

@endsection
