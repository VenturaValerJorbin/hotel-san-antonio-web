@props(['reserva'])
@if ($reserva->estado === 'cancelada')
    <span class="text-muted">Sin saldo</span>
@elseif ($reserva->saldoPendiente > 0)
    <span class="pill pill-saldo">Saldo {{ soles($reserva->saldoPendiente) }}</span>
@else
    <span class="pill pill-pagado">Pagado</span>
@endif
