<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Página caducada | Hotel San Antonio</title>
    <link href="{{ url('assets/vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ recurso('assets/css/estilo.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <main class="sa-card sa-card-cuerpo text-center" style="max-width: 34rem; width: 100%;">
        <p class="text-danger fw-bold mb-2">419</p>
        <h1 class="h3">Página caducada</h1>
        <p>No pudimos validar el formulario. Vuelve a abrir la página e inténtalo de nuevo.</p>
        @php
            $destino = match (true) {
                request()->is('reservas') => route('reservar'),
                request()->is('contacto') => route('contacto'),
                request()->is('login') => route('login'),
                auth()->check() => route('admin.inicio'),
                default => route('inicio'),
            };
        @endphp
        <a class="btn-sa d-inline-block text-decoration-none" href="{{ $destino }}">Volver a empezar</a>
    </main>
</body>
</html>
