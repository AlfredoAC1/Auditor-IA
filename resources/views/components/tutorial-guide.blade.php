@if(!Auth::user()->dismissed_tutorial)
<div id="tutorial-container" class="relative z-[99999]">
    <svg id="tutorial-overlay" class="fixed inset-0 w-full h-full pointer-events-auto transition-opacity duration-150 opacity-0 hidden" style="z-index: 9998;">
        <defs>
            <mask id="tutorial-mask">
                <rect width="100%" height="100%" fill="white" />
                <rect id="tutorial-spotlight" x="0" y="0" width="0" height="0" rx="8" fill="black" class="transition-all duration-150" />
            </mask>
        </defs>
        <rect width="100%" height="100%" fill="rgba(28, 25, 23, 0.45)" mask="url(#tutorial-mask)" />
    </svg>

    <div id="tutorial-card" class="fixed bottom-6 right-6 w-[360px] max-w-[calc(100vw-32px)] bg-surface border border-line rounded-lg shadow-hairline p-6 flex flex-col gap-4 transform transition-all duration-150 scale-95 opacity-0 translate-y-4 hidden" style="z-index: 9999;">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <x-ui.wordmark size="sm" icon-only variant="brown" />
                <x-ui.badge tone="accent">Guía de Ayuda</x-ui.badge>
            </div>
            <button onclick="dismissTutorial(false)" class="text-xs text-ink-muted hover:text-ink transition-colors cursor-pointer">
                Omitir
            </button>
        </div>

        <div class="flex flex-col gap-1.5">
            <h3 id="tutorial-title" class="text-base font-semibold text-ink"></h3>
            <p id="tutorial-description" class="text-sm text-ink-muted leading-relaxed"></p>
        </div>

        <div class="flex items-center justify-between gap-4 mt-1">
            <span class="font-mono text-xs text-ink-subtle" id="tutorial-progress"></span>

            <div class="flex items-center gap-2">
                <button id="tutorial-prev-btn" onclick="prevStep()" class="h-8 px-3 rounded-md bg-surface border border-line-strong hover:bg-subtle text-xs font-medium text-ink transition-colors cursor-pointer hidden">
                    Atrás
                </button>
                <button id="tutorial-next-btn" onclick="nextStep()" class="h-8 px-3.5 rounded-md bg-accent hover:bg-accent-hover border border-accent text-xs font-medium text-white transition-colors cursor-pointer">
                    Siguiente
                </button>
            </div>
        </div>

        <div class="border-t border-line pt-3 flex items-center justify-between">
            <label class="flex items-center gap-2 cursor-pointer select-none">
                <input type="checkbox" id="tutorial-dont-show-again" class="w-3.5 h-3.5 rounded border-line-strong accent-accent">
                <span class="text-xs text-ink-muted hover:text-ink transition-colors">No volver a mostrar este tutorial</span>
            </label>
        </div>
    </div>
</div>

<script>
    const tutorialSteps = [
        {
            title: "¡Bienvenido a Auditor-IA!",
            description: "Esta guía interactiva te enseñará rápidamente cómo utilizar la plataforma para auditar tus documentos y contratos legales de forma inteligente.",
            target: null
        },
        {
            title: "1. Control de Plan y Consumo",
            description: "En esta sección puedes ver el estado de tu plan actual (Básico o Pro) junto con tus límites mensuales de documentos, análisis y almacenamiento.",
            target: "#plan-usage-card"
        },
        {
            title: "2. Sube tus Contratos",
            description: "Arrastra y suelta tu archivo PDF o DOCX aquí. El procesamiento asincrónico iniciará automáticamente para extraer texto y auditar riesgos legales.",
            target: "#upload-zone"
        },
        {
            title: "3. Historial de Análisis",
            description: "Aquí se listarán tus documentos subidos. Una vez procesados con nuestra IA, podrás ver el estado y hacer clic en 'Ver reporte' para abrir el informe de auditoría detallado.",
            target: "#sidebar-recents"
        },
        {
            title: "¡Listo para comenzar!",
            description: "Ya tienes el control total para auditar tus documentos de manera rápida y segura. Si tienes dudas, revisa nuestros recursos integrados.",
            target: null
        }
    ];

    const isPro = {{ Auth::user()->hasProAccess() ? 'true' : 'false' }};
    if (isPro) {
        tutorialSteps.splice(3, 0, {
            title: "3. Tipos de Análisis Especializados",
            description: "Como usuario Pro, tienes acceso ilimitado a todos los tipos de informes (comercial, laboral, etc.). Cada informe aplica reglas y normativas específicas para auditar riesgos.",
            target: "#analysis-types-panel"
        });
        tutorialSteps[4].title = "4. Historial de Análisis";
    }

    let currentStepIndex = 0;
    let isDismissSaved = false;

    function initTutorial() {
        const container = document.getElementById('tutorial-container');
        const overlay = document.getElementById('tutorial-overlay');
        const card = document.getElementById('tutorial-card');

        if (!container || !overlay || !card) return;

        overlay.classList.remove('hidden');
        card.classList.remove('hidden');

        setTimeout(() => {
            overlay.classList.remove('opacity-0');
            card.classList.remove('opacity-0', 'scale-95', 'translate-y-4');
        }, 100);

        renderStep();
    }

    function renderStep() {
        const step = tutorialSteps[currentStepIndex];
        const titleEl = document.getElementById('tutorial-title');
        const descEl = document.getElementById('tutorial-description');
        const progressEl = document.getElementById('tutorial-progress');
        const prevBtn = document.getElementById('tutorial-prev-btn');
        const nextBtn = document.getElementById('tutorial-next-btn');
        const spotlight = document.getElementById('tutorial-spotlight');

        titleEl.textContent = step.title;
        descEl.textContent = step.description;
        progressEl.textContent = `${currentStepIndex + 1} de ${tutorialSteps.length}`;

        if (currentStepIndex === 0) {
            prevBtn.classList.add('hidden');
        } else {
            prevBtn.classList.remove('hidden');
        }

        if (currentStepIndex === tutorialSteps.length - 1) {
            nextBtn.textContent = "Comenzar";
        } else {
            nextBtn.textContent = "Siguiente";
        }

        let targetEl = null;
        if (step.target) {
            targetEl = document.querySelector(step.target);
        }

        if (targetEl) {
            targetEl.scrollIntoView({ behavior: 'auto', block: 'center' });

            setTimeout(() => {
                const rect = targetEl.getBoundingClientRect();
                const padding = 10;

                spotlight.setAttribute('x', (rect.left - padding).toString());
                spotlight.setAttribute('y', (rect.top - padding).toString());
                spotlight.setAttribute('width', (rect.width + padding * 2).toString());
                spotlight.setAttribute('height', (rect.height + padding * 2).toString());
            }, 50);
        } else {
            spotlight.setAttribute('x', '0');
            spotlight.setAttribute('y', '0');
            spotlight.setAttribute('width', '0');
            spotlight.setAttribute('height', '0');
        }
    }

    function nextStep() {
        if (currentStepIndex < tutorialSteps.length - 1) {
            currentStepIndex++;
            renderStep();
        } else {
            dismissTutorial(true);
        }
    }

    function prevStep() {
        if (currentStepIndex > 0) {
            currentStepIndex--;
            renderStep();
        }
    }

    function dismissTutorial(completed = false) {
        const overlay = document.getElementById('tutorial-overlay');
        const card = document.getElementById('tutorial-card');
        const dontShowAgain = document.getElementById('tutorial-dont-show-again').checked;

        if (overlay && card) {
            overlay.classList.add('opacity-0');
            card.classList.add('opacity-0', 'scale-95', 'translate-y-4');

            setTimeout(() => {
                overlay.classList.add('hidden');
                card.classList.add('hidden');
            }, 150);
        }

        if (dontShowAgain || completed) {
            saveDismissState();
        }
    }

    function saveDismissState() {
        if (isDismissSaved) return;
        isDismissSaved = true;

        fetch("{{ route('user.dismiss-tutorial') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            },
            body: JSON.stringify({})
        })
        .then(response => {
            if (!response.ok) {
                console.error("Error saving tutorial dismissal state.");
                isDismissSaved = false;
            }
        })
        .catch(error => {
            console.error("AJAX Error:", error);
            isDismissSaved = false;
        });
    }

    document.addEventListener("DOMContentLoaded", function() {
        const dontShowAgainCheckbox = document.getElementById('tutorial-dont-show-again');
        if (dontShowAgainCheckbox) {
            dontShowAgainCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    saveDismissState();
                }
            });
        }

        const path = window.location.pathname;
        if (path.endsWith('/dashboard') || path.includes('/dashboard')) {
            setTimeout(initTutorial, 800);
        }
    });

    window.addEventListener('resize', () => {
        if (tutorialSteps[currentStepIndex].target) {
            renderStep();
        }
    });
</script>
@endif
