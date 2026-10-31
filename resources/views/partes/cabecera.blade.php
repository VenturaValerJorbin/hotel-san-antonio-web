<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ?? "Inicio" }} | Hotel Turístico San Antonio</title>
    <link href="{{ url("assets/vendor/bootstrap/bootstrap.min.css") }}" rel="stylesheet">
    <link href="{{ url("assets/vendor/bootstrap-icons/bootstrap-icons.min.css") }}" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ url("assets/img/logo.png") }}">
    <link href="{{ recurso("assets/css/estilo.css") }}" rel="stylesheet">
    @stack('styles')
</head>

<body>
    <header class="sa-header">
        {{-- El menu se despliega en escritorio ancho (xl): con tantos enlaces no cabe en pantallas medianas --}}
        <nav class="navbar navbar-expand-xl">
            <div class="container">
                <x-logo />
                <div class="d-flex align-items-center order-xl-last">
                    <a class="btn-linea sa-boton-buscar text-decoration-none" href="{{ url("comprobante") }}">
                        <i class="bi bi-search"></i> <span class="d-none d-sm-inline">Mi reserva</span>
                    </a>
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPublico"
                        aria-controls="menuPublico" aria-expanded="false" aria-label="Abrir menú">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                </div>
                <div class="collapse navbar-collapse" id="menuPublico">
                    <ul class="navbar-nav ms-auto align-items-xl-center">
                        @foreach ($menu as $archivo => $texto)
                            <li class="nav-item">
                                <a class="nav-link {{ $activa === basename($archivo) ? "active" : "" }}" href="{{ url($archivo) }}">{{ $texto }}</a>
                            </li>
                        @endforeach
                        <li class="nav-item ms-xl-3 my-2 my-xl-0">
                            <a class="btn-sa d-inline-block text-decoration-none" href="{{ url("reservar") }}"><i class="bi bi-calendar-check"></i> Reservar</a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    @if ($flash)
        <div class="container mt-3">
            <div class="alert alert-{{ $flash["ok"] ? "success" : "danger" }} mb-0" role="alert">{{ $flash["mensaje"] }}</div>
        </div>
    @endif
