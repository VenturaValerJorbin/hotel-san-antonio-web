<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ?? "Panel" }} | Recepción San Antonio</title>
    <link href="{{ url("assets/vendor/bootstrap/bootstrap.min.css") }}" rel="stylesheet">
    <link href="{{ url("assets/vendor/bootstrap-icons/bootstrap-icons.min.css") }}" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ url("assets/img/logo.png") }}">
    <link href="{{ recurso("assets/css/estilo.css") }}" rel="stylesheet">
    @stack('styles')
</head>

<body>
    <div class="panel-barra d-flex align-items-center justify-content-between px-3 py-2 d-lg-none">
        <x-logo claro="claro" />
        <button class="btn text-white fs-3 p-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#menuPanel" aria-label="Abrir menú">
            <i class="bi bi-list"></i>
        </button>
    </div>

    <div class="panel">
        <aside class="panel-lado offcanvas-lg offcanvas-start" tabindex="-1" id="menuPanel">
            <div class="offcanvas-header d-lg-none">
                <span class="panel-lema">Panel del personal</span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#menuPanel" aria-label="Cerrar"></button>
            </div>
            <div class="offcanvas-body flex-column p-3">
                <div class="mb-4 d-none d-lg-block"><x-logo claro="claro" /></div>
                <nav class="nav flex-column gap-1 mb-auto">
                    @foreach ($opciones as $clave => [$url, $icono, $texto])
                        <a class="nav-link {{ ($activo ?? "") === $clave ? "active" : "" }}" href="{{ url($url) }}">
                            <i class="bi {{ $icono }}"></i> {{ $texto }}
                            @if ($clave === "mensajes" && $mensajesNoLeidos > 0)
                                <span class="badge rounded-pill text-bg-danger ms-1">{{ $mensajesNoLeidos }}</span>
                            @endif
                        </a>
                    @endforeach
                    <a class="nav-link" href="{{ url("") }}"><i class="bi bi-box-arrow-up-right"></i> Ver sitio público</a>
                </nav>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="{{ route('admin.perfil') }}"
                    class="btn btn-outline-light flex-fill {{ request()->routeIs('admin.perfil') ? 'active' : '' }}"
                    @if (request()->routeIs('admin.perfil')) aria-current="page" @endif>
                    Ver mi perfil
                        </a>

                        <form method="post" action="{{ route('logout') }}" class="flex-fill">
                        @csrf
                        <button class="btn btn-outline-light w-100" type="submit">
                        Cerrar sesión
                        </button>
                        </form>
                    </div>

                <div class="panel-lema mt-4">Hospitalidad que deja huellas</div>

            </div>
        </aside>

        <main class="panel-contenido">
            @php
                $cuentaPanel = auth()->user();
                $rolPanel = \Illuminate\Support\Str::headline($cuentaPanel->rol->nombre);
            @endphp
            <header class="panel-encabezado">
                <a class="panel-cuenta" href="{{ route('admin.perfil') }}"
                   @if (request()->routeIs('admin.perfil')) aria-current="page" @endif>
                    <span class="panel-cuenta-inicial" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr(trim($cuentaPanel->nombres), 0, 1)) }}
                    </span>
                    <span class="panel-cuenta-datos">
                        <span class="visually-hidden">Ver mi perfil. </span>
                        <span class="panel-cuenta-rol">{{ $rolPanel }}</span>
                        <strong class="panel-cuenta-nombre">{{ $cuentaPanel->nombres }}</strong>
                    </span>
                    <i class="bi bi-chevron-right panel-cuenta-flecha" aria-hidden="true"></i>
                </a>
            </header>

            @if ($flash)
                <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080">
                    <div id="toastFlash" class="toast align-items-center text-bg-{{ $flash["ok"] ? "success" : "danger" }} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                        <div class="d-flex">
                            <div class="toast-body">{{ $flash["mensaje"] }}</div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
                        </div>
                    </div>
                </div>
            @endif
