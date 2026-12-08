<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ?? "Acceso del personal" }} | Hotel Turístico San Antonio</title>
    <link href="{{ url("assets/vendor/bootstrap/bootstrap.min.css") }}" rel="stylesheet">
    <link href="{{ url("assets/vendor/bootstrap-icons/bootstrap-icons.min.css") }}" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ url("assets/img/logo.png") }}">
    <link href="{{ recurso("assets/css/estilo.css") }}" rel="stylesheet">
    <style>
        body { min-height: 100vh; display: flex; }
        .sa-auth-fondo {
            flex: 1 1 60%;
            background: linear-gradient(0deg, rgba(62,42,35,.55), rgba(62,42,35,.15)), url('{{ url("assets/img/hero/hero-portada.jpg") }}') center/cover no-repeat;
            display: flex; align-items: center; padding: 3rem;
            color: #fff;
        }
        .sa-auth-panel {
            flex: 1 1 40%; min-width: 22rem; max-width: 30rem;
            display: flex; align-items: center; justify-content: center;
            background: #fff; padding: 2rem;
        }
        @media (max-width: 768px) {
            body { flex-direction: column; }
            .sa-auth-fondo { flex: 0 0 12rem; padding: 1.5rem; }
            .sa-auth-panel { flex: 1 1 auto; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="sa-auth-fondo">
        <div>
            <h1 class="serif" style="font-size: 3.2rem;">Hotel San Antonio</h1>
            <div class="mb-2 fs-4" style="color: var(--dorado)">★ ★ ★</div>
            <p class="serif fst-italic" style="font-size: 1.4rem;">Tu mejor experiencia turística en Bagua</p>
        </div>
    </div>
    <div class="sa-auth-panel">
        <div class="w-100" style="max-width: 24rem">
            @if ($flash ?? null)
                <div class="alert alert-{{ $flash["ok"] ? "success" : "danger" }}">{{ $flash["mensaje"] }}</div>
            @endif
            @yield('contenido')
            <p class="text-center text-muted small mt-4 mb-0">Acceso exclusivo para personal autorizado</p>
        </div>
    </div>
    <script src="{{ recurso('assets/js/app.js') }}" defer></script>
</body>
</html>
