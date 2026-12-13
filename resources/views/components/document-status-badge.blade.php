@props(['status'])

@if($status === 'processed')
    <x-ui.badge tone="compliance" dot>Listo</x-ui.badge>
@elseif($status === 'processing')
    <x-ui.badge tone="risk" dot>Analizando...</x-ui.badge>
@elseif($status === 'failed')
    <x-ui.badge tone="critical" dot>Falló</x-ui.badge>
@else
    <x-ui.badge tone="neutral" dot>Pendiente</x-ui.badge>
@endif
