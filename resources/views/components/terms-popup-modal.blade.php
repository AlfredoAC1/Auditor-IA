{{-- First Entry Terms & Requirements Pop-Up Modal Component --}}
<div id="terms-popup-container" class="relative z-99999 hidden" role="dialog" aria-modal="true" aria-labelledby="terms-popup-title">
    <div id="terms-popup-backdrop"
         class="fixed inset-0 bg-ink/40 transition-opacity duration-150 opacity-0 pointer-events-auto"
         style="z-index: 99998;"></div>

    <div id="terms-popup-card"
         class="fixed inset-0 flex items-center justify-center p-4 sm:p-6"
         style="z-index: 99999;">

        <div class="relative w-full max-w-2xl bg-surface border border-line rounded-lg shadow-hairline flex flex-col max-h-[90vh] overflow-hidden transform transition-all duration-150 scale-95 opacity-0">

            {{-- Header --}}
            <div class="px-6 sm:px-8 pt-7 pb-6 border-b border-line">
                <div class="flex items-center gap-2.5 mb-3">
                    <x-ui.wordmark size="sm" icon-only variant="brown" />
                    <p class="text-xs text-ink-muted">Aviso de entrada · Términos y requisitos</p>
                </div>
                <h2 id="terms-popup-title" class="text-2xl sm:text-3xl leading-tight mb-2">Antes de comenzar en Auditor-IA</h2>
                <p class="text-sm text-ink-muted">Lea y acepte las condiciones legales y los requisitos esenciales de uso del servicio.</p>
            </div>

            {{-- Body --}}
            <div class="px-6 sm:px-8 py-6 overflow-y-auto flex flex-col gap-6 text-sm leading-relaxed">
                <div class="p-4 rounded-md bg-risk-soft border border-risk/25 text-ink flex items-start gap-3">
                    <svg class="w-5 h-5 shrink-0 text-risk mt-px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <p><strong class="font-semibold">Requisito obligatorio:</strong> todo usuario que navegue o se registre en Auditor-IA declara comprender los alcances de la inteligencia artificial y la normativa legal aplicable en Chile.</p>
                </div>

                <ol class="flex flex-col divide-y divide-line border-y border-line">
                    @foreach ([
                        ['Exclusión de Asesoría Legal Profesional', 'Auditor-IA es una herramienta SaaS asistida por IA. No es una firma de abogados ni emite dictámenes jurídicos ni representación legal según el Código Orgánico de Tribunales de Chile. Los análisis deben ser validados por un abogado habilitado antes de tomar decisiones vinculantes.'],
                        ['Carácter Probabilístico y Exoneración', 'Los reportes generados son análisis estadísticos basados en modelos de lenguaje. El usuario exonera a Auditor-IA de cualquier responsabilidad por pérdidas o decisiones comerciales derivadas de la suscripción o firma de contratos (Ley N° 19.496).'],
                        ['Privacidad y Aislamiento Multi-Tenant', 'Sus documentos se aíslan por organización bajo la Ley N° 19.628 sobre Protección de la Vida Privada. Sus contratos nunca son comercializados ni utilizados para reentrenar modelos públicos.'],
                    ] as $index => [$title, $body])
                        <li class="py-4 grid grid-cols-[2rem_1fr] gap-2">
                            <span class="font-serif text-lg text-ink-subtle leading-6">{{ $index + 1 }}.</span>
                            <div>
                                <h3 class="text-sm mb-1">{{ $title }}</h3>
                                <p class="text-ink-muted">{{ $body }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>

                <p class="text-ink-muted">
                    ¿Desea revisar el documento legal completo?
                    <a href="{{ route('terms') }}" target="_blank" class="text-ink font-medium underline underline-offset-4 decoration-line-strong hover:decoration-ink">Leer Términos y Condiciones</a>
                </p>
            </div>

            {{-- Footer --}}
            <div class="px-6 sm:px-8 py-6 bg-subtle border-t border-line flex flex-col gap-4">
                <label class="flex items-start gap-3 cursor-pointer select-none">
                    <input type="checkbox" id="terms-popup-checkbox" class="mt-0.5 w-4 h-4 rounded border-line-strong accent-accent cursor-pointer">
                    <span class="text-sm text-ink leading-normal">
                        Entiendo y acepto los <strong class="font-semibold">Términos de Uso, Requisitos y la Exclusión de Responsabilidad Legal</strong> para navegar y registrarme en Auditor-IA.
                    </span>
                </label>

                <div id="terms-popup-warning" class="hidden text-sm text-critical">
                    Debe marcar la casilla para confirmar que ha leído los términos antes de continuar.
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-end gap-3">
                    <x-ui.button variant="secondary" :href="route('terms')" class="w-full sm:w-auto">Ver términos completos</x-ui.button>
                    <x-ui.button id="terms-popup-accept-btn" onclick="handleAcceptTermsPopup()" class="w-full sm:w-auto">Aceptar y continuar</x-ui.button>
                </div>
            </div>

        </div>
    </div>
</div>

