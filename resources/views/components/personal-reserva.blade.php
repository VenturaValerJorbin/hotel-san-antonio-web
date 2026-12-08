@props(['reserva'])
@if ($reserva->usuarioCheckin)
    <div>Entrada: {{ $reserva->usuarioCheckin }} · {{ $reserva->checkinEn }}</div>
@endif
@if ($reserva->usuarioCheckout)
    <div>Salida: {{ $reserva->usuarioCheckout }} · {{ $reserva->checkoutEn }}</div>
@endif
