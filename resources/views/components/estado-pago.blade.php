@props(['reserva'])
@if ($reserva->saldoPendiente > 0)
    <span class="pill pill-saldo">Saldo {{ soles($reserva->saldoPendiente) }}</span>
@else
    <span class="pill pill-pagado">Pagado</span>
@endif
