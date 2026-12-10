@extends('layouts.panel')
@section('contenido')

<h1 class="h3 mb-2">Gestión de habitaciones</h1>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <span class="fw-semibold">{{ count($habitaciones) }} {{ count($habitaciones) === 1 ? 'habitación registrada' : 'habitaciones registradas' }}</span>
    @foreach ($habitacionesPorPiso as $piso => $cantidad)
        <span class="badge rounded-pill text-bg-light border">Piso {{ $piso }} · {{ $cantidad }}</span>
    @endforeach
</div>

<section class="sa-card sa-card-cuerpo mb-4">
    <h2 class="h5">{{ $editar ? "Editar habitación " . $editar->numero : "Nueva habitación" }}</h2>
    <form action="{{ route('admin.habitaciones.store') }}" method="post" class="row g-3" novalidate>
        @csrf
        <input type="hidden" name="id" value="{{ $editar->id ?? 0 }}">

        <div class="col-6 col-md-2">
            <label class="form-label requerido" for="numero">Número</label>
            <input class="form-control @error('numero') is-invalid @enderror" id="numero" name="numero" maxlength="5" value="{{ old("numero", $editar->numero ?? "") }}" required>
            <x-error-campo campo="numero" :dinamico="false" />
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label requerido" for="piso">Piso</label>
            <select class="form-select @error('piso') is-invalid @enderror" id="piso" name="piso" required>
                @foreach ($hotel['pisos'] as $piso)
                    <option value="{{ $piso }}" @selected((string) old('piso', $editar->piso ?? $hotel['pisos'][0]) === (string) $piso)>Piso {{ $piso }}</option>
                @endforeach
            </select>
            <x-error-campo campo="piso" :dinamico="false" />
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label requerido" for="tipo_id">Tipo</label>
            <select class="form-select @error('tipo_id') is-invalid @enderror" id="tipo_id" name="tipo_id" required>
                <option value="">Selecciona...</option>
                @foreach ($tipos as $t)
                    <option value="{{ $t->id }}" {{ (string) old("tipo_id", $editar->tipoId ?? "") === (string) $t->id ? "selected" : "" }}>
                        {{ $t->nombre }} · {{ $t->descripcion }} ({{ soles($t->precioNoche) }})
                    </option>
                @endforeach
            </select>
            <x-error-campo campo="tipo_id" :dinamico="false" />
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label" for="estado">Estado</label>
            <select class="form-select @error('estado') is-invalid @enderror" id="estado" name="estado">
                @foreach ($estados as $clave => $texto)
                    <option value="{{ $clave }}" {{ old("estado", $editar->estado ?? "disponible") === $clave ? "selected" : "" }}>{{ $texto }}</option>
                @endforeach
            </select>
            <x-error-campo campo="estado" :dinamico="false" />
        </div>
        <div class="col-12">
            <label class="form-label" for="descripcion">Descripción (opcional)</label>
            <input class="form-control @error('descripcion') is-invalid @enderror" id="descripcion" name="descripcion" maxlength="255" value="{{ old("descripcion", $editar->descripcion ?? "") }}">
            <x-error-campo campo="descripcion" :dinamico="false" />
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn-sa" type="submit">{{ $editar ? "Guardar cambios" : "Registrar habitación" }}</button>
            @if ($editar)<a class="btn-linea text-decoration-none" href="{{ url("admin/habitaciones") }}">Cancelar</a>@endif
        </div>
    </form>
</section>

<div class="sa-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col" class="text-center">N.º</th><th scope="col">Habitación</th><th>Piso</th><th>Tipo</th><th class="text-end">Precio / noche</th><th>Estado</th><th>Operaciones</th></tr></thead>
            <tbody>
                @forelse ($habitaciones as $h)
                    <tr>
                        <td class="text-center text-muted">{{ $loop->iteration }}</td>
                        <td class="fw-bold">{{ $h->numero }}</td>
                        <td>{{ $h->piso }}</td>
                        <td>
                            {{ $h->tipo }}
                            @if ($h->descripcion)
                                <div class="small text-muted">{{ $h->descripcion }}</div>
                            @endif
                        </td>
                        <td class="text-end">{{ soles($h->precioNoche) }}</td>
                        <td>{{ $estados[$h->estado] ?? $h->estado }}</td>
                        <td>
                            <div class="d-flex gap-1">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ url("admin/habitaciones") }}?editar={{ $h->id }}">Editar</a>
                                <form action="{{ route('admin.habitaciones.destroy') }}" method="post" data-confirmar="¿Eliminar la habitación {{ $h->numero }}?">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $h->id }}">
                                    <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No hay habitaciones registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
