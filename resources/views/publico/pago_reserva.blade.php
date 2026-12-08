@extends('layouts.publico')
@section('contenido')
<x-hero titulo="Pago de reserva" :migas='[["Inicio", ""], ["Pago de reserva", null]]' />

<main class="container py-4">
    <section class="sa-card sa-card-cuerpo mx-auto" style="max-width: 34rem">
        <h2 class="h4">Reserva {{ $pago->reserva->codigo }}</h2>
        <p class="text-muted mb-3">Mercado Pago · entorno de pruebas</p>
        <p>{{ $pago->tipo === 'adelanto' ? 'Adelanto de la reserva' : 'Pago completo' }} · <strong>{{ soles($pago->monto) }}</strong></p>

        @if (session('error_pago'))
            <p class="alert alert-warning" role="alert">{{ session('error_pago') }}</p>
        @endif

        @if ($verificacionPendiente)
            <p class="alert alert-warning" role="alert">No pudimos verificar el estado en Mercado Pago. Puedes consultarlo de nuevo en unos instantes.</p>
        @endif

        @if ($pago->estado === 'reembolsado')
            <p class="alert alert-info">Pago reembolsado por Mercado Pago.</p>
            @if ($pago->reserva->estado === 'cancelada')
                <p>La reserva fue cancelada.</p>
            @endif
        @elseif ($pago->estado === 'aprobado')
            @if ($pago->monto_reembolsado > 0)
                <p class="alert alert-info">Reembolso parcial de {{ soles($pago->monto_reembolsado) }}.</p>
            @else
                <p class="alert alert-success">Pago aprobado.</p>
            @endif
            <a class="btn-sa text-decoration-none" href="{{ route('comprobante', [
                'codigo' => $pago->reserva->codigo, 'numero_documento' => $pago->reserva->huesped->numero_documento,
            ]) }}">Ver comprobante</a>
        @elseif ($pago->estado === 'pendiente')
            <p class="alert alert-warning">El pago está pendiente. La reserva se confirma al verificar el pago.</p>
            <form method="post" action="{{ route('pagos.mercado-pago.iniciar', $pago->mp_referencia) }}">
                @csrf
                <button type="submit" class="btn-sa">Continuar a Mercado Pago</button>
            </form>
            @if ($pago->mp_orden)
                <a class="btn btn-link px-0 mt-2" href="{{ route('pagos.mercado-pago.estado', $pago->mp_referencia) }}">Actualizar estado del pago</a>
            @endif
        @else
            <p class="alert alert-warning">El pago no se completó. Puedes volver a reservar.</p>
            <a class="btn-sa text-decoration-none" href="{{ route('reservar') }}">Volver a reservar</a>
        @endif
    </section>
</main>
@endsection
