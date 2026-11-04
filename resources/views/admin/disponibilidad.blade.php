@extends('layouts.panel')
@section('contenido')

<h1 class="h3 mb-3">Tablero de disponibilidad</h1>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4"><div class="sa-card sa-stat"><i class="bi bi-door-open" style="color:#1E6B3A"></i><div><div class="num">{{ $totales["disponible"] ?? 0 }}</div><div class="text-muted small">Disponibles {{ $desde === date("Y-m-d") ? "hoy" : "el " . fechaLarga($desde) }}</div></div></div></div>
    <div class="col-12 col-md-4"><div class="sa-card sa-stat"><i class="bi bi-calendar-check"></i><div><div class="num">{{ $totales["reservada"] ?? 0 }}</div><div class="text-muted small">Reservadas</div></div></div></div>
    <div class="col-12 col-md-4"><div class="sa-card sa-stat"><i class="bi bi-people" style="color:var(--rojo)"></i><div><div class="num">{{ ($totales["ocupada"] ?? 0) + ($totales["limpieza"] ?? 0) + ($totales["mantenimiento"] ?? 0) }}</div><div class="text-muted small">Ocupadas, en limpieza o mantenimiento</div></div></div></div>
</div>

<form class="sa-card sa-card-cuerpo mb-3" method="get">
    <div class="row g-3 align-items-end">
        <div class="col-7 col-md-4">
            <label class="form-label" for="desde">Desde</label>
            <input class="form-control" type="date" id="desde" name="desde" value="{{ $desde }}">
        </div>
        <div class="col-5 col-md-3">
            <label class="form-label" for="dias">Días</label>
            <select class="form-select" id="dias" name="dias">
                <option value="7" {{ $dias === 7 ? "selected" : "" }}>7 días</option>
                <option value="14" {{ $dias === 14 ? "selected" : "" }}>14 días</option>
            </select>
        </div>
        <div class="col-12 col-md-2"><button class="btn-sa w-100" type="submit">Filtrar</button></div>
    </div>
</form>

<div class="sa-card sa-card-cuerpo">
    <div class="table-responsive">
        <table class="tablero w-100">
            <thead>
                <tr>
                    <th class="text-start">Habitación</th>
                    @foreach ($tablero["fechas"] as $f)
                        <th>{{ $diasSemana[(int) date("w", strtotime($f))] }}<br>{{ date("d/m", strtotime($f)) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($tablero["filas"] as $fila)
                    <tr>
                        <td class="hab">{{ $fila["numero"] }} <small class="text-muted fw-normal">{{ $fila["tipo"] }}</small></td>
                        @foreach ($fila["celdas"] as $estado)
                            <td class="celda celda-{{ $estado }}">{{ $textos[$estado] }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="d-flex flex-wrap gap-3 mt-3 small">
        <span><span class="punto" style="background:#1E6B3A"></span>Disponible</span>
        <span><span class="punto" style="background:#D9A521"></span>Reservada</span>
        <span><span class="punto" style="background:var(--rojo)"></span>Ocupada</span>
        <span><span class="punto" style="background:#2C7A9E"></span>En limpieza</span>
        <span><span class="punto" style="background:#8a807a"></span>Mantenimiento</span>
    </div>
</div>

@endsection
