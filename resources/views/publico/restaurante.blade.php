@extends('layouts.publico')
@section('contenido')
<x-hero
    titulo="Carta del restaurante"
    descripcion="Sabores amazónicos del corazón de Bagua. Disfruta de una experiencia única con lo mejor de nuestra tierra."
    :migas='[["Inicio", ""], ["Restaurante", null]]'
    clase="sa-hero-foto-restaurante" />

<main class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap gap-2 mb-4">
        <span class="sa-caja-crema"><i class="bi bi-clock"></i> <strong>Horario del menú:</strong> 12:00 – 15:00</span>
        <span class="sa-caja-crema"><i class="bi bi-cup-hot"></i> <strong>Menú:</strong> S/ 12 – S/ 16</span>
    </div>

    @if (!empty($carta["Menú del día"]))
        <h2 class="h3"><i class="bi bi-egg-fried text-danger"></i> Menú del día</h2>
        <p class="text-muted">Opciones caseras y nutritivas, con ingredientes de la región.</p>
        <div class="row g-3 mb-5">
            @foreach ($carta["Menú del día"] as $plato)
                <div class="col-12 col-md-6">
                    <article class="sa-card sa-card-cuerpo h-100">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <h3 class="h5">{{ $plato["nombre"] }}</h3>
                            <span class="sa-precio-menu">{{ soles($plato["precio"]) }}</span>
                        </div>
                        <p class="mb-0 text-muted">{{ $plato["descripcion"] }}</p>
                    </article>
                </div>
            @endforeach
        </div>
    @endif

    @if (!empty($carta["Platos a la carta"]))
        <h2 class="h3"><i class="bi bi-cup-straw text-danger"></i> Platos a la carta</h2>
        <p class="text-muted">Especialidades amazónicas que destacan lo mejor de nuestra región.</p>
        <div class="row g-3 mb-4">
            @foreach ($carta["Platos a la carta"] as $plato)
                <div class="col-12 col-md-6 col-lg-4">
                    <article class="sa-card p-2 h-100 d-flex gap-3 align-items-center">
                        <div style="width: 6rem; flex: none"><x-foto :ruta='$plato["foto"]' :alt='$plato["nombre"]' icono="bi-egg-fried" /></div>
                        <div>
                            <h3 class="h6 mb-1">{{ $plato["nombre"] }}</h3>
                            <p class="small text-muted mb-1">{{ $plato["descripcion"] }}</p>
                            <span class="small fw-bold text-danger">{{ $plato["precio"] !== null ? soles($plato["precio"]) : "A la carta" }}</span>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @endif

    <div class="sa-caja-crema">
        <i class="bi bi-leaf"></i> Nuestro restaurante es un servicio complementario del hotel, abierto a huéspedes y público en general.
        Te invitamos a disfrutar de la gastronomía amazónica en un ambiente acogedor y familiar.
    </div>
</main>

@endsection
