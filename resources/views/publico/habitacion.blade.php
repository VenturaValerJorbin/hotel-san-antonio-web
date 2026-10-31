@extends('layouts.publico')
@section('contenido')
<x-hero
    :titulo='"Habitación " . $tipo->nombre'
    :descripcion='$tipo->descripcion'
    :migas='[["Inicio", ""], ["Habitaciones", "habitaciones"], [$tipo->nombre, null]]' />

<main class="container py-4 py-lg-5">
    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="sa-card p-2">
                <x-carrusel :fotos='$tipo->fotos' :alt='"Habitación " . $tipo->nombre' icono="bi-house-heart" :id-base='"detalle-" . $tipo->id' />
            </div>

            <h2 class="h4 mt-4">Descripción</h2>
            <p>{{ $tipo->detalle ?: $tipo->descripcion }}</p>

            <h2 class="h4 mt-4">Comodidades destacadas</h2>
            <div class="d-flex flex-wrap gap-3">
                <span class="sa-servicio"><i class="bi bi-people"></i> {{ $tipo->capacidad }} {{ $tipo->capacidad === 1 ? "persona" : "personas" }}</span>
                @if ($tipo->pisos)
                    <span class="sa-servicio"><i class="bi bi-building"></i> {{ textoPisos($tipo->pisos) }}</span>
                @endif
                @foreach ($tipo->servicios as $s)
                    <span class="sa-servicio"><i class="bi {{ $s["icono"] }}"></i> {{ $s["nombre"] }}</span>
                @endforeach
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <aside class="sa-card sa-card-cuerpo resumen-fijo">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h2 class="h3 mb-1">{{ $tipo->nombre }}</h2>
                        <span class="text-muted"><i class="bi bi-people"></i> {{ $tipo->capacidad }} {{ $tipo->capacidad === 1 ? "persona" : "personas" }}</span>
                    </div>
                    <div class="sa-precio fs-2">{{ soles($tipo->precioNoche) }}<small>por noche</small></div>
                </div>
                <hr>
                <h3 class="h6">Servicios de la habitación</h3>
                <div class="row g-2 mb-3">
                    @foreach ($tipo->servicios as $s)
                        <div class="col-6 small"><i class="bi {{ $s["icono"] }} me-1"></i> {{ $s["nombre"] }}</div>
                    @endforeach
                </div>
                @if ($tipo->pisos)
                    <p class="small mb-3"><i class="bi bi-building me-1"></i> <strong>Ubicación:</strong> {{ textoPisos($tipo->pisos) }}. Al reservar puedes elegir tu piso.</p>
                @endif

                <div class="sa-caja-pago mb-2 small">
                    <strong>Pago de la reserva en línea.</strong>
                    Pagas el 100 % al reservar{{ $beneficio ? ", o solo el " . (float) $beneficio["valor"] . " % si eres huésped frecuente (" . $beneficio["puntos_requeridos"] . " puntos)" : "" }}.
                    <a href="{{ url("puntos") }}">Conoce el programa de puntos</a>.
                </div>
                <div class="sa-caja-crema mb-3 small"><strong>Reserva sin crear cuenta.</strong> Haz tu reserva de forma rápida y sencilla.</div>

                <a class="btn-sa d-block text-center text-decoration-none" href="{{ url("reservar") }}?{{ $query }}">Reservar</a>
                <p class="text-center small text-muted mt-2 mb-0"><i class="bi bi-calendar-heart"></i> Tu descanso te espera en Bagua.</p>
            </aside>
        </div>
    </div>
</main>

@endsection
