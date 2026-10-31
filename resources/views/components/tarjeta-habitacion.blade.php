@props(['tipo', 'consulta' => ''])
<div class="col-12 col-md-6 col-lg-4">
    <article class="sa-card h-100 d-flex flex-column">
        <div class="p-2 pb-0">
            <x-carrusel :fotos="$tipo->fotos" :alt="'Habitación ' . $tipo->nombre" icono="bi-house-heart" :id-base="'tarjeta-' . $tipo->id" />
        </div>
        <div class="sa-card-cuerpo d-flex flex-column flex-grow-1">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <h3 class="h5 mb-1">{{ $tipo->nombre }}</h3>
                    <div class="text-muted small"><i class="bi bi-people"></i> {{ $tipo->capacidad }} {{ $tipo->capacidad === 1 ? 'persona' : 'personas' }}</div>
                </div>
                <div class="sa-precio">{{ soles($tipo->precioNoche) }}<small>por noche</small></div>
            </div>
            <div class="my-3">
                @foreach (array_slice($tipo->servicios, 0, 3) as $servicio)
                    <span class="sa-servicio"><i class="bi {{ $servicio['icono'] }}"></i>{{ $servicio['nombre'] }}</span>
                @endforeach
            </div>
            <div class="mt-auto">
                @if ($tipo->libres !== null)
                    <div class="small mb-2 {{ $tipo->libres > 0 ? 'text-success' : 'text-danger' }} fw-bold">
                        {{ $tipo->libres > 0 ? $tipo->libres . ' disponible(s) en tus fechas' : 'Sin disponibilidad en tus fechas' }}
                    </div>
                @endif
                <a class="btn-linea d-block text-center text-decoration-none" href="{{ url('habitacion') . '?id=' . $tipo->id . ($consulta ? '&' . $consulta : '') }}">Ver detalle</a>
            </div>
        </div>
    </article>
</div>
