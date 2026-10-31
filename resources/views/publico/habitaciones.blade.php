@extends('layouts.publico')
@section('contenido')
<x-hero
    titulo="Nuestras habitaciones"
    descripcion="Comodidad, tranquilidad y una experiencia única en el corazón de la Amazonía."
    :migas='[]'
    etiqueta="Descansa en Bagua"
    clase="sa-hero-foto-habitaciones" />

<main class="container py-5">
    <div class="sa-subtitulo">{{ count($tipos) === 1 ? "Una opción" : count($tipos) . " opciones" }} para tu estadía</div>
    <h2 class="h3 mb-1">Habitaciones del Hotel San Antonio</h2>
    <p class="text-muted">Elige la habitación ideal para tu viaje y vive la calidez de nuestra hospitalidad en Bagua.</p>

    @if ($rangoValido)
        <div class="alert alert-light border small">
            Disponibilidad del <strong>{{ fechaLarga($ingreso) }}</strong> al <strong>{{ fechaLarga($salida) }}</strong>.
            <a href="{{ url("habitaciones") }}">Quitar fechas</a>
        </div>
    @elseif (request()->has("ingreso") || request()->has("salida"))
        <div class="alert alert-warning small">Revisa las fechas: la salida debe ser posterior al ingreso.</div>
    @endif

    <div class="row g-3">
        @foreach ($tipos as $tipo)
            <x-tarjeta-habitacion :tipo="$tipo" :consulta="$consulta" />
        @endforeach
    </div>
</main>

@endsection
