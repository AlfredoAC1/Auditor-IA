@auth
<div
    id="bug-ticket-modal"
    class="fixed inset-0 z-50 hidden bg-ink/40 items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="bug-modal-title"
>
    <div class="bg-surface border border-line rounded-lg w-full max-w-lg shadow-hairline flex flex-col gap-5 p-6 relative">
        <button
            type="button"
            onclick="closeBugTicketModal()"
            class="absolute top-4 right-4 p-1 rounded-md text-ink-muted hover:text-ink hover:bg-subtle transition-colors cursor-pointer"
            aria-label="Cerrar modal"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div class="flex items-center gap-3 border-b border-line pb-4">
            <div class="w-9 h-9 rounded-md bg-risk-soft border border-risk/25 flex items-center justify-center text-risk shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div>
                <h2 id="bug-modal-title" class="text-xl">Reportar un Error</h2>
                <p class="text-xs text-ink-muted">Envía información detallada sobre el fallo encontrado</p>
            </div>
        </div>

        <form method="POST" action="{{ route('tickets.store') }}" class="flex flex-col gap-4">
            @csrf

            <div class="flex flex-col gap-1.5">
                <label for="bug-title" class="text-sm font-medium text-ink">
                    Título o asunto <span class="text-critical">*</span>
                </label>
                <input
                    type="text"
                    id="bug-title"
                    name="title"
                    required
                    placeholder="Ej. Error al procesar archivo PDF de contrato"
                    class="w-full h-10 bg-surface border border-line-strong rounded-md text-ink placeholder:text-ink-subtle text-sm px-3.5 focus:border-accent focus:outline-none transition-colors"
                >
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="bug-description" class="text-sm font-medium text-ink">
                    Descripción del problema <span class="text-critical">*</span>
                </label>
                <textarea
                    id="bug-description"
                    name="description"
                    rows="4"
                    required
                    placeholder="Describe qué estabas haciendo y qué error apareció..."
                    class="w-full bg-surface border border-line-strong rounded-md text-ink placeholder:text-ink-subtle text-sm px-3.5 py-2.5 focus:border-accent focus:outline-none resize-y transition-colors"
                ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-line">
                <x-ui.button variant="ghost" onclick="closeBugTicketModal()" class="cursor-pointer">
                    Cancelar
                </x-ui.button>
                <x-ui.button type="submit" class="cursor-pointer">
                    Enviar Reporte
                </x-ui.button>
            </div>
        </form>
    </div>
</div>

<script>
function openBugTicketModal() {
    const modal = document.getElementById('bug-ticket-modal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.getElementById('bug-title')?.focus();
    }
}

function closeBugTicketModal() {
    const modal = document.getElementById('bug-ticket-modal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeBugTicketModal();
    }
});
</script>
@endauth
