@extends('layouts.panel')
@section('contenido')

<h1 class="h3 mb-3">Gestión de reservas</h1>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4"><div class="sa-card sa-stat"><i class="bi bi-journal-check"></i><div><div class="num">{{ (int) $resumen["por_llegar"] }}</div><div class="text-muted small">Por llegar</div></div></div></div>
    <div class="col-12 col-md-4"><div class="sa-card sa-stat"><i class="bi bi-people"></i><div><div class="num">{{ (int) $resumen["llegadas_hoy"] }}</div><div class="text-muted small">Llegadas de hoy</div></div></div></div>
    <div class="col-12 col-md-4"><div class="sa-card sa-stat"><i class="bi bi-wallet2"></i><div><div class="num">{{ (int) $resumen["con_saldo"] }}</div><div class="text-muted small">Con saldo por cobrar</div></div></div></div>
</div>

<form class="sa-card sa-card-cuerpo mb-3" method="get">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label" for="buscar">Buscar por huésped o DNI</label>
            <input class="form-control" id="buscar" name="buscar" placeholder="Nombre, apellido o DNI..." value="{{ $filtros["buscar"] }}" autocomplete="off">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="ingreso">Fecha de ingreso</label>
            <input class="form-control" type="date" id="ingreso" name="ingreso" value="{{ $filtros["ingreso"] }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="estado">Estado</label>
            <select class="form-select" id="estado" name="estado">
                <option value="">Todos</option>
                @foreach ($estados as $clave => $texto)
                    <option value="{{ $clave }}" {{ $filtros["estado"] === $clave ? "selected" : "" }}>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button class="btn-sa flex-grow-1" type="submit">Filtrar</button>
            <a class="btn-linea text-decoration-none" href="{{ url("admin/reservas") }}" title="Quitar filtros"><i class="bi bi-x-lg"></i></a>
        </div>
    </div>
</form>



<!-- Celular: una tarjeta por reserva -->
<div class="d-md-none">
    @foreach ($reservas as $r)
        <article class="sa-card sa-card-cuerpo mb-2">
            <div class="d-flex justify-content-between"><strong>{{ $r->huesped }}</strong><span class="pill pill-{{ $r->estado }}">{{ $estados[$r->estado] ?? $r->estado }}</span></div>
            <div class="small text-muted">
                {{ $r->tipo }} · Hab. {{ $r->habitacion }} · {{ $r->codigo }}
                @if ($r->planPension !== "Solo alojamiento") · {{ $r->planPension }}@endif
            </div>
            <div class="small my-2"><i class="bi bi-calendar3"></i> {{ fechaLarga($r->fechaIngreso) }} → {{ fechaLarga($r->fechaSalida) }}</div>
            <div class="small text-muted"><x-personal-reserva :reserva="$r" /></div>
            <div class="d-flex justify-content-between align-items-center"><x-estado-pago :reserva="$r" /><span><x-acciones-reserva :reserva="$r" /></span></div>
        </article>
    @endforeach
</div>

<!-- Tablet y escritorio: tabla -->
<div class="sa-card d-none d-md-block">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Huésped</th><th>Habitación</th><th>Ingreso</th><th>Salida</th><th>Estado</th><th>Pago</th><th class="text-end">Total</th><th>Personal</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                @foreach ($reservas as $r)
                    <tr>
                        <td>{{ $r->huesped }}<br><small class="text-muted">{{ $r->documento }} · {{ $r->codigo }}</small></td>
                        <td>
                            {{ $r->tipo }}<br><small class="text-muted">Hab. {{ $r->habitacion }}</small>
                            @if ($r->planPension !== "Solo alojamiento")<br><small class="text-muted">{{ $r->planPension }}</small>@endif
                        </td>
                        <td>{{ fechaLarga($r->fechaIngreso) }}</td>
                        <td>{{ fechaLarga($r->fechaSalida) }}</td>
                        <td><span class="pill pill-{{ $r->estado }}">{{ $estados[$r->estado] ?? $r->estado }}</span></td>
                        <td><x-estado-pago :reserva="$r" /></td>
                        <td class="text-end">{{ soles($r->montoTotal) }}</td>
                        <td class="small text-muted"><x-personal-reserva :reserva="$r" /></td>
                        <td><x-acciones-reserva :reserva="$r" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@if (!$reservas)
    <p class="text-center text-muted my-4">No hay reservas con esos filtros.</p>
@else
    <p class="text-muted small mt-2">Mostrando {{ count($reservas) }} reserva(s).</p>
@endif

@endsection
