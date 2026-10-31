@props(['titulo', 'descripcion' => '', 'migas' => [], 'etiqueta' => '', 'clase' => ''])
<section class="sa-hero{{ $clase ? ' ' . $clase : '' }}">
    <div class="container">
        @if ($migas)
            <div class="migas mb-2">
                @foreach ($migas as [$nombre, $ruta])
                    @if (!$loop->first) / @endif
                    @if ($ruta !== null)
                        <a href="{{ url($ruta) }}">{{ $nombre }}</a>
                    @else
                        <span class="actual">{{ $nombre }}</span>
                    @endif
                @endforeach
            </div>
        @endif
        @if ($etiqueta)
            <div class="etiqueta mb-2">{{ $etiqueta }}</div>
        @endif
        <h1>{{ $titulo }}</h1>
        @if ($descripcion)
            <p class="mt-2 mb-0">{{ $descripcion }}</p>
        @endif
    </div>
</section>
