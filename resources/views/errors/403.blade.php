<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso denegado | Hotel San Antonio</title>
    <link href="{{ url('assets/vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ recurso('assets/css/estilo.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <main class="sa-card sa-card-cuerpo text-center" style="max-width: 34rem; width: 100%;">
        <p class="text-danger fw-bold mb-2">403</p>
        <h1 class="h3">Acceso denegado</h1>
        <p>No tienes permiso para acceder a esta función.</p>
        <a class="btn-sa d-inline-block text-decoration-none" href="{{ auth()->check() ? route('admin.inicio') : route('inicio') }}">Volver al inicio</a>
    </main>
</body>
</html>
