@props(['fotos', 'alt', 'icono' => 'bi-image', 'idBase' => 'carrusel'])
@if (count($fotos) <= 1)
    <x-foto :ruta="$fotos[0] ?? null" :alt="$alt" :icono="$icono" />
@else
    @php($id = $idBase . '-' . substr(md5($alt . implode('', $fotos)), 0, 8))
    <div id="{{ $id }}" class="carousel slide sa-carrusel" data-bs-ride="carousel">
        <div class="carousel-indicators">
            @foreach ($fotos as $indice => $ruta)
                <button type="button" data-bs-target="#{{ $id }}" data-bs-slide-to="{{ $indice }}"
                    @if ($loop->first) class="active" aria-current="true" @endif
                    aria-label="Foto {{ $indice + 1 }}"></button>
            @endforeach
        </div>
        <div class="carousel-inner">
            @foreach ($fotos as $indice => $ruta)
                <div class="carousel-item{{ $loop->first ? ' active' : '' }}">
                    <img class="sa-foto" src="{{ url($ruta) }}" alt="{{ $alt }} - foto {{ $indice + 1 }}" loading="lazy">
                </div>
            @endforeach
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#{{ $id }}" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Anterior</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#{{ $id }}" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Siguiente</span>
        </button>
    </div>
@endif
