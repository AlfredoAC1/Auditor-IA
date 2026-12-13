@props([
    'documents',
])

<div class="overflow-x-auto bg-surface border border-line rounded-lg">
    <table class="w-full text-left border-collapse" id="documents-table">
        <thead>
            <tr class="border-b border-line text-xs font-medium text-ink-muted bg-subtle">
                <th class="px-6 py-3.5">Documento</th>
                <th class="px-6 py-3.5">Fecha</th>
                <th class="px-6 py-3.5">Estado</th>
                <th class="px-6 py-3.5 text-right">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line text-sm text-ink">
            @foreach($documents as $doc)
                <tr
                    class="hover:bg-subtle/60 transition-colors"
                    data-document-row="{{ $doc->id }}"
                    data-document-status="{{ $doc->status->value }}"
                >
                    <td class="px-6 py-4 font-medium text-ink max-w-xs truncate">
                        {{ $doc->original_filename }}
                    </td>
                    <td class="px-6 py-4 text-ink-muted text-xs">
                        {{ $doc->created_at->diffForHumans() }}
                    </td>
                    <td class="px-6 py-4" data-document-status-cell="{{ $doc->id }}">
                        @include('components.document-status-badge', ['status' => $doc->status->value])
                    </td>
                    <td class="px-6 py-4 text-right flex items-center justify-end gap-2" data-document-action-cell="{{ $doc->id }}">
                        @if($doc->status->value === 'processed')
                            <x-ui.button size="sm" variant="secondary" :href="route('analysis.show', $doc->id)">
                                Ver reporte
                            </x-ui.button>
                        @else
                            <span class="text-ink-subtle text-xs">—</span>
                        @endif

                        <form action="{{ route('dashboard.documents.destroy', $doc->id) }}" method="POST" class="inline" onsubmit="return confirm('¿Estás seguro de eliminar este documento y todo su análisis asociado en cascada?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-surface hover:bg-critical-soft text-ink-muted hover:text-critical border border-line hover:border-critical/25 transition-colors cursor-pointer" title="Eliminar documento en cascada" aria-label="Eliminar documento">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
