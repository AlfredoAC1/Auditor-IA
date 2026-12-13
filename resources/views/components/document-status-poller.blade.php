@props([
    'pendingDocumentIds' => [],
])

@if(count($pendingDocumentIds) > 0)
<script>
(function () {
    const pendingIds = @json($pendingDocumentIds);
    const statusUrlTemplate = @json(route('dashboard.document.status', ['document' => '__ID__']));
    const pollIntervalMs = 2500;

    const badgeHtml = {
        processed: `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border text-xs font-medium bg-compliance-soft text-compliance border-compliance/20"><span class="w-1.5 h-1.5 rounded-full bg-compliance"></span>Listo</span>`,
        processing: `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border text-xs font-medium bg-risk-soft text-risk border-risk/25"><span class="w-1.5 h-1.5 rounded-full bg-risk"></span>Analizando...</span>`,
        failed: `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border text-xs font-medium bg-critical-soft text-critical border-critical/20"><span class="w-1.5 h-1.5 rounded-full bg-critical"></span>Falló</span>`,
        pending: `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border text-xs font-medium bg-subtle text-ink-muted border-line"><span class="w-1.5 h-1.5 rounded-full bg-ink-subtle"></span>Pendiente</span>`,
    };

    let activeIds = [...pendingIds];
    let timer = null;

    function statusUrl(id) {
        return statusUrlTemplate.replace('__ID__', id);
    }

    async function pollDocument(id) {
        try {
            const response = await fetch(statusUrl(id), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (!response.ok) return;

            const data = await response.json();
            const statusCell = document.querySelector(`[data-document-status-cell="${id}"]`);
            const actionCell = document.querySelector(`[data-document-action-cell="${id}"]`);
            const row = document.querySelector(`[data-document-row="${id}"]`);

            if (statusCell && badgeHtml[data.status]) {
                statusCell.innerHTML = badgeHtml[data.status];
            }

            if (row) {
                row.dataset.documentStatus = data.status;
            }

            if (data.status === 'processed' && actionCell && data.analysis_url) {
                actionCell.innerHTML = `<a href="${data.analysis_url}" class="inline-flex items-center justify-center gap-2 font-medium rounded-md border transition-colors duration-150 bg-surface border-line-strong text-ink hover:bg-subtle h-8 px-3 text-[13px]">Ver reporte</a>`;
            }

            if (data.is_terminal) {
                activeIds = activeIds.filter((activeId) => activeId !== id);
            }
        } catch (error) {
            console.warn('Document status poll failed', id, error);
        }
    }

    function tick() {
        if (activeIds.length === 0) {
            if (timer) clearInterval(timer);
            return;
        }

        activeIds.forEach((id) => pollDocument(id));
    }

    if (activeIds.length > 0) {
        tick();
        timer = setInterval(tick, pollIntervalMs);
    }
})();
</script>
@endif
