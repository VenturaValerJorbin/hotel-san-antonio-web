@props(['ruta' => null, 'alt', 'icono' => 'bi-image'])
@if ($ruta)
    <img class="sa-foto" src="{{ url($ruta) }}" alt="{{ $alt }}" loading="lazy">
@else
    <div class="sa-foto" role="img" aria-label="{{ $alt }}"><i class="bi {{ $icono }}"></i></div>
@endif
